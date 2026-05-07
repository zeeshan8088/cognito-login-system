<?php
require_once __DIR__ . '/../src/CognitoAuth.php';

$auth = new CognitoAuth();

// Protected page — redirect if not authenticated
if (!$auth->isAuthenticated()) {
    header('Location: login.php');
    exit;
}

$user = $auth->getCurrentUser();
$activities = getRecentActivity($user['email']);
$loginTime = date('M j, Y \a\t g:i A', $user['login_time']);
$sessionDuration = time() - $user['login_time'];
$hours = floor($sessionDuration / 3600);
$minutes = floor(($sessionDuration % 3600) / 60);
$sessionStr = ($hours > 0 ? "{$hours}h " : '') . "{$minutes}m";
$initials = strtoupper(substr($user['name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SecureAuth Portal - Dashboard">
    <title>Dashboard — SecureAuth Portal</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="bg-animation">
        <div class="orb"></div>
        <div class="orb"></div>
        <div class="orb"></div>
    </div>

    <div class="page-wrapper dashboard-layout">
        <!-- Navigation -->
        <nav class="nav">
            <div class="nav-inner">
                <a href="dashboard.php" class="nav-brand">
                    <div class="brand-icon">🔐</div>
                    <span>SecureAuth</span>
                </a>
                <div class="nav-user">
                    <div class="user-info">
                        <div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
                        <div class="user-email"><?= htmlspecialchars($user['email']) ?></div>
                    </div>
                    <div class="avatar"><?= $initials ?></div>
                </div>
            </div>
        </nav>

        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <!-- Welcome -->
            <div class="welcome-section">
                <h2>Welcome back, <span class="gradient-text"><?= htmlspecialchars(explode(' ', $user['name'])[0]) ?></span> 👋</h2>
                <p>Your secure dashboard powered by AWS Cognito authentication.</p>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon purple">🛡️</div>
                    <div class="stat-value">Active</div>
                    <div class="stat-label">Auth Status</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green">⏱️</div>
                    <div class="stat-value"><?= $sessionStr ?></div>
                    <div class="stat-label">Session Duration</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon blue">📊</div>
                    <div class="stat-value"><?= count($activities) ?></div>
                    <div class="stat-label">Total Activities</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange">🌐</div>
                    <div class="stat-value">ap-south-1</div>
                    <div class="stat-label">AWS Region</div>
                </div>
            </div>

            <!-- Panels -->
            <div class="panels-grid">
                <!-- Profile Panel -->
                <div class="panel">
                    <div class="panel-header">
                        <span class="panel-icon">👤</span>
                        <h3>Profile Information</h3>
                    </div>
                    <div class="profile-rows">
                        <div class="row">
                            <span class="label">Full Name</span>
                            <span class="value"><?= htmlspecialchars($user['name']) ?></span>
                        </div>
                        <div class="row">
                            <span class="label">Email</span>
                            <span class="value"><?= htmlspecialchars($user['email']) ?></span>
                        </div>
                        <div class="row">
                            <span class="label">Login Time</span>
                            <span class="value"><?= $loginTime ?></span>
                        </div>
                        <div class="row">
                            <span class="label">Auth Provider</span>
                            <span class="value">AWS Cognito</span>
                        </div>
                        <div class="row">
                            <span class="label">Status</span>
                            <span class="status-badge active"><span class="dot"></span> Verified</span>
                        </div>
                    </div>
                </div>

                <!-- Activity Panel -->
                <div class="panel">
                    <div class="panel-header">
                        <span class="panel-icon">📋</span>
                        <h3>Recent Activity</h3>
                    </div>
                    <?php if (empty($activities)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">📭</div>
                            <p>No activity recorded yet.<br>Activity logging requires MySQL.</p>
                        </div>
                    <?php else: ?>
                        <ul class="activity-list">
                            <?php foreach ($activities as $act): ?>
                                <?php
                                    $iconClass = strtolower($act['action']);
                                    $icons = ['login' => '🟢', 'logout' => '🔴', 'register' => '🔵'];
                                    $icon = $icons[$iconClass] ?? '⚪';
                                    $timeAgo = time() - strtotime($act['created_at']);
                                    if ($timeAgo < 60) $timeStr = 'just now';
                                    elseif ($timeAgo < 3600) $timeStr = floor($timeAgo / 60) . 'm ago';
                                    elseif ($timeAgo < 86400) $timeStr = floor($timeAgo / 3600) . 'h ago';
                                    else $timeStr = floor($timeAgo / 86400) . 'd ago';
                                ?>
                                <li>
                                    <div class="activity-icon <?= $iconClass ?>"><?= $icon ?></div>
                                    <span class="activity-text">
                                        <strong><?= htmlspecialchars(ucfirst(strtolower($act['action']))) ?></strong>
                                        from <?= htmlspecialchars($act['ip_address']) ?>
                                    </span>
                                    <span class="activity-time"><?= $timeStr ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Architecture Badge -->
            <div class="architecture-badge">
                <h4>Technology Stack</h4>
                <div class="tech-stack">
                    <div class="tech-item">
                        <div class="tech-icon aws">☁️</div>
                        <span>AWS</span>
                    </div>
                    <div class="tech-item">
                        <div class="tech-icon cognito">🔐</div>
                        <span>Cognito</span>
                    </div>
                    <div class="tech-item">
                        <div class="tech-icon linux">🐧</div>
                        <span>Linux</span>
                    </div>
                    <div class="tech-item">
                        <div class="tech-icon apache">🌐</div>
                        <span>Apache</span>
                    </div>
                    <div class="tech-item">
                        <div class="tech-icon mysql">🗄️</div>
                        <span>MySQL</span>
                    </div>
                    <div class="tech-item">
                        <div class="tech-icon php">🐘</div>
                        <span>PHP 8</span>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="dashboard-actions">
                <a href="logout.php" class="btn btn-danger">🚪 Sign Out</a>
            </div>
        </div>
    </div>

    <script>
        // Auto-refresh session duration every 30 seconds
        setInterval(() => { location.reload(); }, 60000);
    </script>
</body>
</html>
