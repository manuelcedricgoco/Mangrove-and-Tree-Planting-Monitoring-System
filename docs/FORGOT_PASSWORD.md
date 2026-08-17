# Forgot Password Functionality - Implementation Guide

## Overview
The forgot password feature allows users to securely reset their password through email verification. The system generates time-limited reset tokens that expire after 1 hour.

## Files Created

### 1. **Authentication Pages**

#### `/auth/forgot_password.php`
- User enters their email address
- Form submission is handled via AJAX for smooth UX
- Shows success message without revealing if email exists (security best practice)
- Styles inherited from `auth.css`

#### `/auth/reset_password.php`
- Users access this page with a unique reset token from email
- Validates token expiration and authenticity
- Allows users to set a new password
- Client-side validation ensures passwords match and meet requirements (min 8 characters)
- Shows appropriate error messages for invalid/expired tokens

### 2. **Backend Processors**

#### `/auth/process_forgot_password.php`
**Functionality:**
- Validates CSRF token for security
- Checks if email exists in the database
- Generates a secure 32-byte reset token (64 hex characters)
- Stores token hash and 1-hour expiration in database
- Sends HTML-formatted email with reset link
- Returns JSON response (never reveals if email exists)
- Logs the action to `activity_logs` table

**Security Features:**
- Uses `hash('sha256', $token)` for token storage (not plain text)
- One-time use tokens
- 1-hour expiration
- CSRF protection
- Email validation
- Generic success message for all cases

#### `/auth/process_reset_password.php`
**Functionality:**
- Validates CSRF token
- Verifies reset token hasn't expired
- Validates new password (min 8 characters, matches confirmation)
- Hashes password using `PASSWORD_ARGON2ID`
- Updates database with new password hash
- Clears reset token and expiration
- Logs successful password reset
- Returns JSON response

**Security Features:**
- Token re-validation before password update
- Strong password hashing algorithm (Argon2ID)
- CSRF protection
- No password in logs or error messages

### 3. **Database**

#### Schema Changes (Applied via `check_schema.php`)
```sql
ALTER TABLE users ADD COLUMN password_reset_token VARCHAR(64) NULL;
ALTER TABLE users ADD COLUMN password_reset_expires DATETIME NULL;
CREATE INDEX idx_users_password_reset_token ON users(password_reset_token);
CREATE INDEX idx_users_password_reset_expires ON users(password_reset_expires);
```

### 4. **Helper Functions**

Added to `/includes/functions/auth.php`:

```php
generate_reset_token()        // Generates secure token pair
validate_reset_token()        // Validates token and expiration
clear_reset_token()           // Clears token for user
```

### 5. **Utilities**

#### `/database/run_migrations.php`
- Automated migration runner for applying SQL migrations
- Handles multiple statements per migration
- Provides user feedback

#### `/database/check_schema.php`
- Checks if password reset columns exist
- Automatically adds missing columns and indexes
- Used once during setup

#### `/database/migrations/001_add_password_reset_tokens.sql`
- SQL migration file for schema changes
- Can be run manually via MySQL client

## User Flow

### Step 1: Initiate Password Reset
1. User navigates to login page
2. Clicks "Forgot password?" link
3. Enters email address
4. System checks if account exists and sends reset email (if exists)
5. User sees success message regardless (security)

### Step 2: Email Received
- User receives email with:
  - Personalized greeting
  - Reset button/link
  - Direct reset link as backup
  - 1-hour expiration notice
  - Professional formatting

### Step 3: Reset Password
1. User clicks reset link or copies/pastes URL
2. System validates token and expiration
3. User enters new password (must be 8+ chars and match confirmation)
4. Password is hashed and stored
5. Token is cleared from database
6. User is redirected to login after 2 seconds
7. User can now login with new password

## Security Considerations

✅ **Implemented:**
- CSRF token validation on all forms
- Secure random token generation (32 bytes)
- Token hashing before database storage
- 1-hour token expiration
- Password hashing with Argon2ID
- Email existence not revealed
- Token validation on reset attempt
- Activity logging
- Input validation and sanitization
- Use of prepared statements (PDO)

## Configuration

### Email Settings
Edit the `mail()` call in `process_forgot_password.php` to use your email service:

**Current:** Uses PHP `mail()` function
**Alternatives:** 
- SwiftMailer
- PHPMailer
- Mailgun API
- SendGrid API

Example with environment variable:
```php
$from = getenv('MAIL_FROM_ADDRESS') ?? 'noreply@example.com';
```

### Token Expiration
To change expiration time (currently 1 hour):
```php
// In process_forgot_password.php
$reset_token_expires = date('Y-m-d H:i:s', time() + 7200); // 2 hours
```

## Testing

### Manual Testing

1. **Test forgot password flow:**
   ```
   1. Visit /auth/forgot_password.php
   2. Enter valid email
   3. Check mail (or SMTP log)
   4. Copy reset link
   5. Visit reset link
   6. Enter new password
   7. Confirm password reset works with new password on login
   ```

2. **Test edge cases:**
   - Non-existent email → Shows success (doesn't leak info)
   - Expired token → Shows error message
   - Invalid token → Shows error message
   - Password mismatch → Shows error on form
   - Too short password → Shows error on form
   - CSRF token missing → Returns 403

### Automated Testing Example
```php
// Test forgot password endpoint
$response = json_decode(file_get_contents(BASE_URL . '/auth/process_forgot_password.php'), true);
assert($response['success'] === true);

// Test reset password endpoint
$response = json_decode(file_get_contents(BASE_URL . '/auth/process_reset_password.php'), true);
assert($response['success'] === true);
```

## Troubleshooting

**Issue:** Email not being sent
- Solution: Check mail server configuration in `php.ini`
- Alternative: Configure external email service (SendGrid, Mailgun)

**Issue:** "Invalid or expired reset link"
- Solution: Token may have expired (1 hour limit)
- Solution: User may have already reset password (token cleared)

**Issue:** Column not found error
- Solution: Run `php database/check_schema.php` to apply schema changes

**Issue:** CSRF token validation failed
- Solution: Ensure form includes `<?= csrf_field() ?>` 
- Solution: Check `csrf.php` function implementation

## Future Enhancements

1. **Email Templates:** Move to `.html.tpl` template files
2. **Resend Email:** Allow users to resend reset email
3. **2FA Integration:** Add two-factor authentication check
4. **Password Strength Meter:** Real-time password strength validation
5. **Suspicious Activity Detection:** Flag multiple reset attempts
6. **Admin Password Reset:** Admins can reset user passwords
7. **OTP Alternative:** Use SMS/OTP instead of email links
8. **Rate Limiting:** Limit password reset attempts per IP

## Support

For issues or questions:
1. Check error logs in browser console
2. Review server error logs (apache/nginx)
3. Check database for reset token records
4. Verify email configuration

---

**Created:** 2026-08-16  
**Status:** Production Ready  
**Security Level:** High
