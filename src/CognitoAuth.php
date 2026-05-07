<?php
/**
 * CognitoAuth - AWS Cognito Authentication Handler
 * Handles register, login, confirm, and logout via AWS SDK
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/config.php';

use Aws\CognitoIdentityProvider\CognitoIdentityProviderClient;
use Aws\Exception\AwsException;

class CognitoAuth
{
    private CognitoIdentityProviderClient $client;
    private string $userPoolId;
    private string $clientId;

    public function __construct()
    {
        $this->userPoolId = COGNITO_USER_POOL_ID;
        $this->clientId = COGNITO_APP_CLIENT_ID;

        $this->client = new CognitoIdentityProviderClient([
            'version' => 'latest',
            'region'  => AWS_REGION,
        ]);
    }

    /**
     * Register a new user
     */
    public function register(string $email, string $password, string $name): array
    {
        try {
            $result = $this->client->signUp([
                'ClientId' => $this->clientId,
                'Username' => $email,
                'Password' => $password,
                'UserAttributes' => [
                    ['Name' => 'email', 'Value' => $email],
                    ['Name' => 'name',  'Value' => $name],
                ],
            ]);

            // Auto-confirm the user (for demo purposes)
            $this->client->adminConfirmSignUp([
                'UserPoolId' => $this->userPoolId,
                'Username'   => $email,
            ]);

            logActivity($email, 'REGISTER');

            return [
                'success' => true,
                'message' => 'Account created successfully! You can now log in.',
            ];
        } catch (AwsException $e) {
            $code = $e->getAwsErrorCode();
            $msg = match ($code) {
                'UsernameExistsException'    => 'An account with this email already exists.',
                'InvalidPasswordException'   => 'Password does not meet requirements: min 8 chars, uppercase, lowercase, and number.',
                'InvalidParameterException'  => 'Please check your input and try again.',
                default                      => 'Registration failed: ' . $e->getAwsErrorMessage(),
            };
            return ['success' => false, 'message' => $msg];
        }
    }

    /**
     * Authenticate a user
     */
    public function login(string $email, string $password): array
    {
        try {
            $result = $this->client->adminInitiateAuth([
                'AuthFlow'       => 'ADMIN_USER_PASSWORD_AUTH',
                'ClientId'       => $this->clientId,
                'UserPoolId'     => $this->userPoolId,
                'AuthParameters' => [
                    'USERNAME' => $email,
                    'PASSWORD' => $password,
                ],
            ]);

            $authResult = $result->get('AuthenticationResult');
            $idToken = $authResult['IdToken'];
            $accessToken = $authResult['AccessToken'];
            $refreshToken = $authResult['RefreshToken'] ?? '';

            // Decode ID token to get user attributes
            $payload = $this->decodeJwtPayload($idToken);

            // Store in session
            $_SESSION['authenticated'] = true;
            $_SESSION['id_token']      = $idToken;
            $_SESSION['access_token']  = $accessToken;
            $_SESSION['refresh_token'] = $refreshToken;
            $_SESSION['user_email']    = $payload['email'] ?? $email;
            $_SESSION['user_name']     = $payload['name'] ?? 'User';
            $_SESSION['login_time']    = time();

            logActivity($email, 'LOGIN');

            return ['success' => true, 'message' => 'Login successful!'];
        } catch (AwsException $e) {
            $code = $e->getAwsErrorCode();
            $msg = match ($code) {
                'NotAuthorizedException'       => 'Incorrect email or password.',
                'UserNotFoundException'        => 'No account found with this email.',
                'UserNotConfirmedException'    => 'Please verify your email before logging in.',
                'PasswordResetRequiredException' => 'You need to reset your password.',
                default                        => 'Login failed: ' . $e->getAwsErrorMessage(),
            };
            return ['success' => false, 'message' => $msg];
        }
    }

    /**
     * Log out the current user
     */
    public function logout(): array
    {
        try {
            if (!empty($_SESSION['access_token'])) {
                $this->client->globalSignOut([
                    'AccessToken' => $_SESSION['access_token'],
                ]);
            }

            $email = $_SESSION['user_email'] ?? 'unknown';
            logActivity($email, 'LOGOUT');

            session_unset();
            session_destroy();

            return ['success' => true, 'message' => 'Logged out successfully.'];
        } catch (AwsException $e) {
            // Even if Cognito signout fails, destroy local session
            session_unset();
            session_destroy();
            return ['success' => true, 'message' => 'Logged out.'];
        }
    }

    /**
     * Check if user is authenticated
     */
    public function isAuthenticated(): bool
    {
        return isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true;
    }

    /**
     * Get current user info from session
     */
    public function getCurrentUser(): ?array
    {
        if (!$this->isAuthenticated()) {
            return null;
        }
        return [
            'email'      => $_SESSION['user_email'] ?? '',
            'name'       => $_SESSION['user_name'] ?? '',
            'login_time' => $_SESSION['login_time'] ?? 0,
        ];
    }

    /**
     * Decode JWT payload (base64)
     */
    private function decodeJwtPayload(string $jwt): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return [];
        }
        $payload = base64_decode(strtr($parts[1], '-_', '+/'));
        return json_decode($payload, true) ?: [];
    }
}
