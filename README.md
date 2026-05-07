# SecureAuth Portal — AWS Cognito + LAMP Stack Login System

A production-ready user authentication system built with **AWS Cognito** and a **LAMP stack** (Linux, Apache, MySQL, PHP) deployed on AWS Elastic Beanstalk.

## Features

- 🔐 **User Registration** — Sign up with email, password, and name via AWS Cognito
- 🔑 **User Login** — Secure authentication using Cognito `ADMIN_USER_PASSWORD_AUTH` flow
- 🛡️ **Protected Dashboard** — Session-based access control with JWT token validation
- 🚪 **Logout** — Cognito global sign-out with local session destruction
- 📋 **Activity Logging** — MySQL-backed audit trail of login/logout/register events
- 💎 **Modern UI** — Glassmorphism design with animated gradients and responsive layout

## Architecture

```
┌────────────┐     ┌──────────────┐     ┌─────────────────┐
│   Browser  │────▶│  Apache/PHP  │────▶│  AWS Cognito    │
│            │◀────│  (EC2 t3)    │◀────│  User Pool      │
└────────────┘     │  + MariaDB   │     └─────────────────┘
                   └──────────────┘
```

## Tech Stack

| Component | Technology |
|-----------|-----------|
| Auth      | AWS Cognito User Pool |
| Server    | Amazon Linux 2023 (EC2 t3.micro) |
| Web       | Apache 2.4 |
| Backend   | PHP 8.3 + AWS SDK for PHP |
| Database  | MariaDB 10.5 (activity logging) |
| Deploy    | AWS Elastic Beanstalk |

## Pages

| Page | URL | Description |
|------|-----|-------------|
| Login | `/login.php` | Email/password authentication |
| Register | `/register.php` | New account creation with password strength meter |
| Dashboard | `/dashboard.php` | Protected user dashboard with profile & activity |
| Logout | `/logout.php` | Sign out and session cleanup |

## Deployment

```bash
eb init -p "PHP 8.3" cognito-login-app --region ap-south-1
eb create cognito-login-env --instance-type t3.micro --single
```

## Author

Built by **zeeshan8088** as a cloud engineering project demonstrating AWS Cognito integration with a LAMP stack.
