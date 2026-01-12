# Admin User Management

## Table Structure: admin_users

### Columns
- **id** (INT, AUTO_INCREMENT, PRIMARY KEY) - Unique identifier
- **username** (VARCHAR(50), UNIQUE) - Admin username
- **email** (VARCHAR(100), UNIQUE) - Admin email address
- **password_hash** (VARCHAR(255)) - Hashed password using Argon2ID
- **role** (ENUM) - User role: 'superadmin', 'admin', 'moderator'
- **is_active** (BOOLEAN) - Account status (TRUE/FALSE)
- **last_login** (TIMESTAMP) - Last successful login time
- **created_at** (TIMESTAMP) - Account creation time
- **updated_at** (TIMESTAMP) - Last update time

## Default Admin Accounts

### 1. Super Admin
- **Username:** `superadmin`
- **Email:** `admin@restaurant.com`
- **Password:** `admin123`
- **Role:** `superadmin`
- **Permissions:** Full system access

### 2. Regular Admin
- **Username:** `admin`
- **Email:** `manager@restaurant.com`
- **Password:** `admin456`
- **Role:** `admin`
- **Permissions:** Manage users, content, and basic settings

### 3. Moderator
- **Username:** `moderator`
- **Email:** `mod@restaurant.com`
- **Password:** `mod789`
- **Role:** `moderator`
- **Permissions:** Content moderation only

## Role Hierarchy & Permissions

### Superadmin
- Complete system control
- Manage all admin accounts
- System configuration
- Database operations
- User management
- Full backup/restore access

### Admin
- User management (non-admin users)
- Content management
- Menu management
- Order management
- Basic reporting
- Moderator permissions

### Moderator
- Content approval/rejection
- User suspension (temporary)
- Comment/review management
- Basic reporting access
- Limited user actions

## Security Notes

⚠️ **IMPORTANT:** Change default passwords immediately after first login!

### Password Requirements
- Minimum 8 characters
- At least one uppercase letter
- At least one lowercase letter
- At least one number
- At least one special character

### Security Features
- Argon2ID password hashing
- CSRF protection
- Session timeout
- Login attempt logging
- Rate limiting
- IP-based restrictions (configurable)

## Login Process

1. Navigate to `/pages/new_admin_login.php`
2. Enter admin credentials
3. System verifies admin_users table
4. Checks role and active status
5. Updates last_login timestamp
6. Creates secure admin session

## Session Management

Admin sessions include:
- Standard user session data
- `is_admin` flag set to TRUE
- `user_role` with admin level
- Enhanced security validation
- Automatic logout after inactivity

## Database Setup

To create the table and default accounts, run:

```sql
-- Execute the SQL file
SOURCE create_admin_table.sql;
```

Or execute individual commands in phpMyAdmin or MySQL CLI.

## API Integration

The admin system integrates with:
- Existing Auth class for session management
- Security class for validation
- Database class for data operations
- CSRF token system for form protection

## Password Reset

Admin password reset requires:
- Email verification
- Admin approval for non-superadmin accounts
- Secure token generation
- Expiration time (1 hour)
- Audit logging

## Audit Trail

All admin actions are logged:
- Login attempts (successful/failed)
- User creation/modification
- Permission changes
- System configuration changes
- Data exports/imports

## Integration Points

- **Login Page:** `/pages/new_admin_login.php`
- **Login Process:** `/auth/admin_login_process.php`
- **Auth Class:** Extended for admin verification
- **Security Class:** Enhanced admin validation
- **Database:** New admin_users table

## Future Enhancements

- Two-factor authentication (2FA)
- IP whitelisting
- Session management interface
- Admin activity dashboard
- Role-based API endpoints
- Bulk user management
- Automated backup system