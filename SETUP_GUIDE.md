# SecureAuth Portal — Complete Setup Guide (For Friends)

> **Clone this repo and deploy your own AWS Cognito + LAMP Stack Login System**
> Time needed: ~30 minutes

---

## Prerequisites (Install These First)

Before starting, make sure you have these installed on your **Windows PC**:

| Tool | Download Link | How to Check if Installed |
|------|--------------|--------------------------|
| **Git** | https://git-scm.com/download/win | Open PowerShell → type `git --version` |
| **AWS CLI v2** | https://awscli.amazonaws.com/AWSCLIV2.msi | `aws --version` |
| **EB CLI** | `pip install awsebcli` | `eb --version` |
| **Python 3.10+** | https://www.python.org/downloads/ | `python --version` |
| **AWS Free Tier Account** | https://aws.amazon.com/free/ | `aws sts get-caller-identity` |

### Setting up AWS CLI (if not done)

1. Go to **AWS Console** → search **IAM** → click **Users** → **Create User**
2. Give it a name like `cli-user`, check **Programmatic access**
3. Attach policy: **AdministratorAccess** (for simplicity)
4. Save the **Access Key ID** and **Secret Access Key**
5. Open PowerShell and run:

```powershell
aws configure
```

Enter:
```
AWS Access Key ID: <paste your access key>
AWS Secret Access Key: <paste your secret key>
Default region name: ap-south-1
Default output format: json
```

Verify it works:
```powershell
aws sts get-caller-identity
```
You should see your account ID.

---

## Step-by-Step Deployment Guide

> ⚠️ **IMPORTANT:** Open **PowerShell** for ALL commands. Do NOT use Command Prompt (cmd).
> Run each block of commands one at a time. Wait for each to finish before running the next.

---

### STEP 1: Clone the Repository

```powershell
cd $HOME\Desktop
git clone https://github.com/zeeshan8088/cognito-login-system.git
cd cognito-login-system
```

✅ **Check:** You should see all the project files — `login.php`, `dashboard.php`, `src/`, `css/`, etc.

---

### STEP 2: Create Your Own Cognito User Pool

Each person needs their **own** User Pool (you can't share one).

```powershell
aws cognito-idp create-user-pool --pool-name CognitoLoginApp --auto-verified-attributes email --username-attributes email --mfa-configuration OFF --region ap-south-1 --output json
```

📝 **From the output, find and copy the `"Id"` value.** It looks like: `ap-south-1_XyZ123abc`

Example output (look for this line):
```json
"Id": "ap-south-1_XyZ123abc",
```

**Save this! This is your USER POOL ID.**

---

### STEP 3: Create an App Client

Replace `YOUR_POOL_ID` below with the ID you just copied:

```powershell
aws cognito-idp create-user-pool-client --user-pool-id YOUR_POOL_ID --client-name "LoginAppClient" --explicit-auth-flows ALLOW_USER_PASSWORD_AUTH ALLOW_REFRESH_TOKEN_AUTH ALLOW_USER_SRP_AUTH ALLOW_ADMIN_USER_PASSWORD_AUTH --no-generate-secret --region ap-south-1 --output json
```

📝 **From the output, find and copy the `"ClientId"` value.** It looks like: `3m4riha55mcr741456uc4padv7`

**Save this! This is your APP CLIENT ID.**

---

### STEP 4: Update the Config File with YOUR IDs

Open the file `src/config.php` in any text editor (VS Code, Notepad++, etc.)

Find these 2 lines (around lines 10-11):
```php
define('COGNITO_USER_POOL_ID', 'ap-south-1_OpFHqxQqw');
define('COGNITO_APP_CLIENT_ID', '3m4riha55mcr741456uc4padv7');
```

**Replace them with YOUR values:**
```php
define('COGNITO_USER_POOL_ID', 'ap-south-1_YOUR_POOL_ID_HERE');
define('COGNITO_APP_CLIENT_ID', 'YOUR_CLIENT_ID_HERE');
```

**Save the file.**

---

### STEP 5: Update the IAM Policy File

Open `cognito-policy.json` in a text editor.

Find this line:
```json
"Resource": "arn:aws:cognito-idp:ap-south-1:902906904753:userpool/ap-south-1_OpFHqxQqw"
```

You need to replace TWO things:
- `902906904753` → **Your AWS Account ID** (run `aws sts get-caller-identity` to find it)
- `ap-south-1_OpFHqxQqw` → **Your User Pool ID** from Step 2

So it becomes:
```json
"Resource": "arn:aws:cognito-idp:ap-south-1:YOUR_ACCOUNT_ID:userpool/YOUR_POOL_ID"
```

**Save the file.**

---

### STEP 6: Create the EB Instance Role (First-time only)

> If you've never used Elastic Beanstalk before, you need to create the instance role.
> If you've used EB before, skip to Step 7.

```powershell
# Create the trust policy file
@'
{
    "Version": "2012-10-17",
    "Statement": [
        {
            "Effect": "Allow",
            "Principal": { "Service": "ec2.amazonaws.com" },
            "Action": "sts:AssumeRole"
        }
    ]
}
'@ | Out-File -FilePath trust-policy.json -Encoding utf8

# Create the role
aws iam create-role --role-name aws-elasticbeanstalk-ec2-role --assume-role-policy-document file://trust-policy.json

# Attach required policies
aws iam attach-role-policy --role-name aws-elasticbeanstalk-ec2-role --policy-arn arn:aws:iam::aws:policy/AWSElasticBeanstalkWebTier
aws iam attach-role-policy --role-name aws-elasticbeanstalk-ec2-role --policy-arn arn:aws:iam::aws:policy/AWSElasticBeanstalkMulticontainerDocker
aws iam attach-role-policy --role-name aws-elasticbeanstalk-ec2-role --policy-arn arn:aws:iam::aws:policy/AWSElasticBeanstalkWorkerTier

# Create instance profile and add role to it
aws iam create-instance-profile --instance-profile-name aws-elasticbeanstalk-ec2-role
aws iam add-role-to-instance-profile --instance-profile-name aws-elasticbeanstalk-ec2-role --role-name aws-elasticbeanstalk-ec2-role
```

> 💡 If any command says "already exists", that's fine — skip it and move on.

---

### STEP 7: Attach Cognito Permissions to the EB Role

```powershell
aws iam put-role-policy --role-name aws-elasticbeanstalk-ec2-role --policy-name CognitoAccessPolicy --policy-document file://cognito-policy.json
```

✅ **No output = success.**

---

### STEP 8: Initialize Elastic Beanstalk

```powershell
eb init cognito-login-app -p "PHP 8.3" --region ap-south-1
```

✅ **Expected output:** `Application cognito-login-app has been created.`

> ⚠️ If it asks about CodeCommit, type **N** and press Enter.
> ⚠️ If it asks about SSH, type **N** and press Enter.

---

### STEP 9: Commit Your Changes

Since you changed `config.php` and `cognito-policy.json`, commit them:

```powershell
git add -A
git commit -m "Updated Cognito config with my own User Pool"
```

---

### STEP 10: Deploy! 🚀

```powershell
eb create cognito-login-env --instance-type t3.micro --single --timeout 20
```

⏳ **This takes 3-5 minutes.** Wait for it to finish.

✅ **Expected output (at the end):**
```
INFO    Application available at cognito-login-env.xxxxxxxx.ap-south-1.elasticbeanstalk.com.
INFO    Successfully launched environment: cognito-login-env
```

📝 **Copy that URL — that's your live website!**

---

### STEP 11: Test Your App

1. Open the URL from Step 10 in your browser
2. You should see the **Login page** (dark theme with animated gradient)
3. Click **"Create one"** to go to the Register page
4. Fill in your **Name**, **Email**, and **Password** (min 8 chars, 1 uppercase, 1 lowercase, 1 number)
5. Click **"Create Account"**
6. You'll be redirected to login — enter your email and password
7. You should see the **Dashboard** with your name and profile info!

---

## Troubleshooting — Common Problems & Fixes

### Problem: "403 Forbidden" when opening the URL
**Fix:** Make sure your PHP files (login.php, etc.) are in the **root** of the project, NOT inside a `public/` folder. Then redeploy:
```powershell
git add -A
git commit -m "fix file structure"
eb deploy
```

### Problem: "500 Internal Server Error"
**Fix:** Check EB logs for the actual error:
```powershell
eb logs
```
Look for `error.log` lines — they tell you what went wrong.

Most common cause: Wrong Cognito IDs in `src/config.php`. Double-check them.

### Problem: "Registration failed" or "Login failed" errors on the page
**Fix:** The IAM policy is probably wrong. Make sure:
1. Your AWS Account ID in `cognito-policy.json` is correct
2. Your User Pool ID in `cognito-policy.json` matches `config.php`
3. You ran Step 7 (attaching the policy)

Re-run:
```powershell
aws iam put-role-policy --role-name aws-elasticbeanstalk-ec2-role --policy-name CognitoAccessPolicy --policy-document file://cognito-policy.json
```

### Problem: "eb create" fails with role/profile error
**Fix:** Go back to Step 6 and create the instance role. Run ALL commands even if some say "already exists".

### Problem: "Invalid password" when registering
**Fix:** Password must have ALL of these:
- At least 8 characters
- At least 1 uppercase letter (A-Z)
- At least 1 lowercase letter (a-z)
- At least 1 number (0-9)

Example valid password: `MyPass123`

### Problem: Want to redeploy after making changes
```powershell
git add -A
git commit -m "description of what you changed"
eb deploy
```

---

## Cleanup — Delete Everything When Done (To avoid charges)

> ⚠️ Only do this AFTER your review is complete!

```powershell
# Delete the Elastic Beanstalk environment and application
eb terminate cognito-login-env --force

# Delete the Cognito User Pool (replace with YOUR pool ID)
aws cognito-idp delete-user-pool --user-pool-id YOUR_POOL_ID --region ap-south-1

# Remove the IAM policy
aws iam delete-role-policy --role-name aws-elasticbeanstalk-ec2-role --policy-name CognitoAccessPolicy
```

---

## Quick Reference Card

| What | Value |
|------|-------|
| **Region** | ap-south-1 (Mumbai) |
| **Instance Type** | t3.micro (Free Tier) |
| **PHP Version** | 8.3 |
| **Config File** | `src/config.php` (edit Cognito IDs here) |
| **IAM Policy** | `cognito-policy.json` (edit Account ID & Pool ID here) |
| **Deploy Command** | `eb deploy` |
| **View Logs** | `eb logs` |
| **Check Status** | `eb status` |
| **Open in Browser** | `eb open` |

---

**That's it! If you follow Steps 1-11 exactly, you'll have your own working login system in ~30 minutes.** 🎉
