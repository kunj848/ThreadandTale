# Thread & Tale — Production `.env` Template

Copy these keys into `.env` (or `.env.production`) on your live hosting server and fill in your real production values. **Never commit `.env` with real secrets to public Git repositories.**

```env
# 1. Application URL & Environment
APP_NAME="Thread & Tale"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

# 2. MongoDB Atlas Database (Primary)
MONGODB_URI=mongodb+srv://<username>:<password>@<cluster-url>/?retryWrites=true&w=majority
MONGODB_DATABASE=threadandteals

# 2B. MySQL Secondary Synchronized Database (Hostinger MySQL / Local XAMPP)
MYSQL_SYNC_ENABLED=true
MYSQL_HOST=localhost
MYSQL_PORT=3306
MYSQL_DATABASE=threadtale
MYSQL_USERNAME=your_mysql_user
MYSQL_PASSWORD=your_mysql_password
MYSQL_CHARSET=utf8mb4

# 3. Gmail SMTP (Use a 16-character Google App Password, NOT your normal Gmail password)
SMTP_HOST=smtp.gmail.com
SMTP_PORT=465
SMTP_SECURE=ssl
SMTP_USER=your_sender_email@gmail.com
SMTP_PASS=your_16_char_app_password
SMTP_FROM_EMAIL=your_sender_email@gmail.com
SMTP_FROM_NAME="Thread & Tale"
ADMIN_REGISTERED_EMAIL=your_admin_email@gmail.com

# 4. Checkout Email OTP & Security
CHECKOUT_REQUIRE_EMAIL_OTP=true
OTP_EXPIRY_SECONDS=300
OTP_RESEND_COOLDOWN=60

# 5. Google OAuth (Update Authorized Origins in Google Cloud Console)
GOOGLE_CLIENT_ID=your_google_oauth_client_id.apps.googleusercontent.com

# 6. Optional: Live SMS OTP Gateway (Only needed if enabling SMS OTP)
FAST2SMS_API_KEY=
TWILIO_SID=
TWILIO_AUTH_TOKEN=
TWILIO_PHONE_NUMBER=
SMS_WEBHOOK_URL=

# 7. Optional: Courier Tracking (Leave blank if not yet active)
COURIER_PROVIDER=
SHIPROCKET_EMAIL=
SHIPROCKET_PASSWORD=
SHIPROCKET_WEBHOOK_TOKEN=
DELHIVERY_API_TOKEN=
DELHIVERY_WEBHOOK_SECRET=
```
