# WhatsApp Email Router

A comprehensive automation system that routes WhatsApp messages to departments, forwards them via email, and sends automatic replies.

## Features

- **Webhook Message Reception** - Meta/Facebook WhatsApp Cloud API integration
- **Smart Routing** - Keyword-based department routing
- **Email Forwarding** - SMTP delivery to department mailboxes
- **Auto-Reply System** - Department and keyword-specific templates
- **Interactive Menu** - Button-based department selection
- **Conversation Management** - State-based conversation tracking (24-hour sessions)
- **Media Support** - Images, videos, audio, and documents
- **Admin Panel** - Comprehensive management interface
- **Reporting** - PDF and Excel export

## Requirements

- PHP 8.1 or higher
- PostgreSQL 12 or higher
- Composer
- SSL certificate (HTTPS required)
- SMTP server access
- Meta Business account

## Installation

### 1. Clone the Repository

```bash
git clone <repo-url>
cd wp-otomasyon
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Configure Environment Variables

```bash
cp .env.example .env
```

Edit the `.env` file (details below).

### 4. Set Up the Database

```bash
# Create the database in PostgreSQL
psql -U postgres -c "CREATE DATABASE whatsapp_router;"

# Run migrations
psql -U postgres -d whatsapp_router -f database/migrations/001_initial_schema.sql
psql -U postgres -d whatsapp_router -f database/migrations/002_add_media_support.sql
psql -U postgres -d whatsapp_router -f database/migrations/003_add_message_direction.sql
psql -U postgres -d whatsapp_router -f database/migrations/004_add_response_metrics.sql
```

### 5. Web Server Configuration

#### Apache (.htaccess)

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

#### Nginx

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ \.php$ {
    fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    include fastcgi_params;
}
```

## Facebook/Meta Developer Setup

### Step 1: Meta Developer Account

1. Go to [developers.facebook.com](https://developers.facebook.com)
2. Log in with your Facebook account
3. If you don't have a developer account, click "Get Started" to create one

### Step 2: Create an App

1. Click "Create App" from the "My Apps" menu
2. Select "Other" and click "Next"
3. Choose "Business" type
4. Enter an app name (e.g., "WhatsApp Router")
5. Enter a contact email
6. Select your Business Portfolio if available
7. Click "Create App"

### Step 3: Add WhatsApp Product

1. In the app dashboard, go to "Add products to your app"
2. Find "WhatsApp" and click "Set up"
3. You'll be prompted to create a Meta Business account if you don't have one

### Step 4: WhatsApp API Settings

Go to **WhatsApp > API Setup** in the left menu:

#### Test Phone Number
- Meta provides an automatic test phone number
- You can send messages to 5 test numbers with this

#### Important Information to Note

You'll find the following on this page:

| Information | Description | .env Variable |
|-------------|-------------|---------------|
| Phone Number ID | Your test number's ID | `WHATSAPP_PHONE_NUMBER_ID` |
| WhatsApp Business Account ID | Business account ID | `WHATSAPP_BUSINESS_ACCOUNT_ID` |

#### Creating a Temporary Access Token

Click the "Generate" button on the API Setup page:
- This token is valid for **24 hours**
- Can be used for testing
- A permanent token is required for production (see Step 7)

### Step 5: Webhook Configuration

Go to **WhatsApp > Configuration** in the left menu:

1. **Webhook URL (Callback URL):**
   ```
   https://your-domain.com/webhook
   ```

2. **Verify Token:**
   - Set a secure token of your choice (e.g., `my-secret-verify-token-123`)
   - This value must match `WHATSAPP_VERIFY_TOKEN` in your `.env` file

3. Click **Verify and Save**
   - Meta will send a GET request to your URL
   - If your app responds correctly, the webhook will be registered

4. In the **Webhook Fields** section, select:
   - `messages` - Required to receive incoming messages

### Step 6: App Permissions

Go to **App Review > Permissions and Features** in the left menu:

Request the following permissions:
- `whatsapp_business_messaging` - For sending messages
- `whatsapp_business_management` - For business management

**Note:** These permissions are already active during testing. App Review is required for production.

### Step 7: Permanent Access Token (System User)

Temporary tokens expire after 24 hours. For a permanent token:

1. Go to [business.facebook.com/settings](https://business.facebook.com/settings)
2. Select **Users > System Users** from the left menu
3. Click "Add" to create a new System User:
   - Name: `whatsapp-router-api`
   - Role: `Admin`
4. Click on the created user
5. Click "Add Assets" and add your WhatsApp app (Full Control)
6. Click "Generate New Token"
7. Select permissions:
   - `whatsapp_business_messaging`
   - `whatsapp_business_management`
8. Copy the token and store it securely

### Step 8: App Secret

1. Go to **App Dashboard > Settings > Basic**
2. Click "Show" next to "App Secret"
3. Save this value as `WHATSAPP_APP_SECRET` in your `.env` file

## Configuration

### .env File

```env
# Application Settings
APP_NAME="WhatsApp Router"
APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=Europe/Istanbul
APP_URL=https://your-domain.com

# WhatsApp API Configuration
WHATSAPP_VERIFY_TOKEN=your-webhook-verify-token
WHATSAPP_APP_SECRET=your-app-secret-from-meta
WHATSAPP_ACCESS_TOKEN=your-system-user-token
WHATSAPP_PHONE_NUMBER_ID=your-phone-number-id

# Database (PostgreSQL)
DB_HOST=localhost
DB_PORT=5432
DB_DATABASE=whatsapp_router
DB_USERNAME=postgres
DB_PASSWORD=your-secure-password

# SMTP Configuration
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@your-domain.com
MAIL_FROM_NAME="WhatsApp Notifications"

# Department Email Addresses
DEPT_SALES_EMAIL=sales@your-domain.com
DEPT_SUPPORT_EMAIL=support@your-domain.com
DEPT_BILLING_EMAIL=billing@your-domain.com
DEPT_GENERAL_EMAIL=info@your-domain.com
```

### Variable Descriptions

| Variable | Description |
|----------|-------------|
| `WHATSAPP_VERIFY_TOKEN` | Verification token set during webhook setup |
| `WHATSAPP_APP_SECRET` | App secret for message signature verification |
| `WHATSAPP_ACCESS_TOKEN` | System User token for API calls |
| `WHATSAPP_PHONE_NUMBER_ID` | WhatsApp phone number ID |

## Usage

### Admin Panel

1. Navigate to `https://your-domain.com/admin` in your browser
2. Default login credentials:
   - **Username:** admin
   - **Password:** admin123

   **Important:** Change the password after first login!

### Admin Panel Features

| Page | Description |
|------|-------------|
| Dashboard | Message statistics, charts, recent messages |
| Conversations | Message history by phone number |
| Departments | Add/edit departments, email settings |
| Routing Rules | Keyword-department mappings |
| Settings | Global auto-reply templates |
| Logs | All message records, search and filtering |
| Reports | Analytics, PDF/Excel export |

### Message Flow

```
1. User sends a WhatsApp message
          ↓
2. Meta sends POST request to webhook
          ↓
3. Signature is verified (HMAC-SHA256)
          ↓
4. New user receives welcome message + department buttons
          ↓
5. User selects department or writes message
          ↓
6. Department is determined by keyword
          ↓
7. Message is forwarded to department email
          ↓
8. Auto-reply is sent to user
          ↓
9. All activity is logged to database
```

### Conversation States

| State | Description |
|-------|-------------|
| `new` | New user, welcome message is sent |
| `awaiting_selection` | Waiting for department selection |
| `active` | Active conversation, routing to selected department |

Conversations automatically reset after 24 hours.

### Changing Department

Users can return to the department selection menu by typing:
- `menu`
- `change`
- `reset`

## API Endpoints

### Webhook Verification

```
GET /webhook?hub.mode=subscribe&hub.verify_token=TOKEN&hub.challenge=CHALLENGE
```

Meta calls this endpoint during webhook setup.

### Message Reception

```
POST /webhook
Content-Type: application/json
X-Hub-Signature-256: sha256=SIGNATURE

{
  "entry": [{
    "changes": [{
      "value": {
        "messages": [...]
      }
    }]
  }]
}
```

## Database Schema

### Tables

| Table | Description |
|-------|-------------|
| `admin_users` | Admin users |
| `departments` | Departments and email addresses |
| `routing_rules` | Keyword routing rules |
| `message_logs` | Message records (monthly partitions) |
| `conversations` | Active conversation states |
| `settings` | System settings (key-value) |
| `daily_stats` | Daily statistics |
| `department_daily_stats` | Department-based daily statistics |
| `hourly_stats` | Hourly distribution statistics |

### Default Departments

| Slug | Name | Example Keywords |
|------|------|------------------|
| `sales` | Sales | price, buy, product, campaign |
| `support` | Support | problem, error, help, not working |
| `billing` | Billing | invoice, payment, collection |
| `general` | General | (default - when no match) |

## Troubleshooting

### Webhook Verification Failed

**Problem:** Meta cannot verify the webhook.

**Solutions:**
1. Ensure the URL is HTTPS (HTTP won't work)
2. Check that the SSL certificate is valid
3. Verify `WHATSAPP_VERIFY_TOKEN` in `.env` matches what you entered in Meta
4. Check that port 443 is accessible on your server

### Messages Not Sending

**Problem:** Auto-replies are not being sent.

**Solutions:**
1. Check that `WHATSAPP_ACCESS_TOKEN` is valid
2. If using a temporary token, it may have expired (24 hours)
3. Verify `WHATSAPP_PHONE_NUMBER_ID` is correct
4. Check log files: `storage/logs/app-*.log`

### Emails Not Sending

**Problem:** Department emails are not being sent.

**Solutions:**
1. Check SMTP settings
2. If using Gmail, ensure you've created an "App Password"
3. Check the SMTP port (587/TLS or 465/SSL)
4. Verify the port is open in your firewall

### Log Files

Check log files for debugging:

```bash
# View recent logs
tail -f storage/logs/app-$(date +%Y-%m-%d).log

# Filter error lines
grep -i error storage/logs/app-*.log
```

## Security

### Important Notes

1. **Change Password:** Change the admin password after first login
2. **Token Security:** Never share Access Token and App Secret
3. **HTTPS Required:** Meta only accepts HTTPS webhooks
4. **.env Protection:** Don't add `.env` file to Git
5. **Signature Verification:** Message signatures are verified with `WHATSAPP_APP_SECRET`

### Changing Admin Password

```bash
# Generate new password hash with PHP
php -r "echo password_hash('your-new-password', PASSWORD_DEFAULT) . PHP_EOL;"

# Update in database
psql -U postgres -d whatsapp_router -c "UPDATE admin_users SET password_hash='HASH' WHERE username='admin';"
```

## Project Structure

```
wp-otomasyon/
├── admin/                  # Admin panel files
│   ├── api/               # Admin API endpoints
│   ├── assets/            # CSS and JS files
│   └── includes/          # Shared components
├── bootstrap/             # Application bootstrap
├── config/                # Configuration files
├── database/              # Database migrations
│   └── migrations/
├── public/                # Web-accessible folder
├── src/                   # Application source code
│   ├── Controllers/       # Request handlers
│   ├── Database/          # Database connection
│   ├── Helpers/           # Helper classes
│   ├── Middleware/        # Middleware layers
│   ├── Models/            # Data models
│   ├── Repositories/      # Database access layer
│   └── Services/          # Business logic services
├── storage/               # Logs and temporary files
│   └── logs/
├── .env.example           # Example environment variables
├── composer.json          # PHP dependencies
└── index.php              # Main entry point
```

## Dependencies

| Package | Version | Description |
|---------|---------|-------------|
| `php` | ^8.1 | PHP runtime |
| `phpmailer/phpmailer` | ^6.9 | Email sending |
| `vlucas/phpdotenv` | ^5.6 | Environment variables |
| `monolog/monolog` | ^3.5 | Logging |
| `tecnickcom/tcpdf` | ^6.7 | PDF generation |
| `phpoffice/phpspreadsheet` | ^2.0 | Excel generation |

## License

This project is licensed under the [MIT License](LICENSE).
