# Restaurant Menu Management System

A secure, professional restaurant menu management system built with PHP, MySQL, and Tailwind CSS.

## Features

### Security Features
- **Authentication System**: Secure login with bcrypt password hashing
- **CSRF Protection**: Prevents cross-site request forgery attacks
- **SQL Injection Protection**: Uses prepared statements exclusively
- **XSS Protection**: All output is properly escaped
- **File Upload Security**: Validates file types, sizes, and content
- **Rate Limiting**: Prevents brute force attacks
- **Session Security**: Secure session configuration with regeneration

### Admin Panel
- **Dashboard**: Overview of menu statistics
- **Category Management**: Add, edit, delete categories and subcategories
- **Menu Item Management**: Complete CRUD operations for menu items
- **Image Upload**: Secure file handling for menu item images
- **Audit Logging**: Track all admin activities

### Customer Menu
- **Responsive Design**: Works on all devices
- **Category Navigation**: Easy browsing by categories
- **Shopping Cart**: Add items to cart with quantity management
- **Real-time Updates**: Dynamic loading of menu data
- **Discount Display**: Shows discounted prices with percentage off

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- XAMPP/WAMP/LAMP stack

### Setup Instructions

1. **Clone or extract** the files to your web directory (`htdocs/restsix`)

2. **Database Setup**:
   ```sql
   -- Import the database schema
   mysql -u root -p < database.sql
   ```
   Or use phpMyAdmin to import `database.sql`

3. **Configure Database**:
   - Edit `config/Database.php` if needed
   - Default: localhost, root user, no password

4. **Set Permissions**:
   ```bash
   chmod 755 assets/uploads/
   chmod 755 assets/uploads/images/
   chmod 755 assets/uploads/images/menu/
   ```

5. **Access the Application**:
   - **Admin Panel**: `http://localhost/restsix/login.php`
     - Username: `admin`
     - Password: `admin123`
   - **Public Menu**: `http://localhost/restsix/`

## File Structure

```
restsix/
├── config/
│   └── Database.php          # Database connection class
├── includes/
│   ├── Auth.php             # Authentication system
│   └── Security.php         # Security utilities
├── admin/
│   ├── dashboard.php        # Admin dashboard
│   ├── categories.php       # Category management
│   ├── menu_items.php       # Menu item management
│   ├── category_form.php    # Category add/edit form
│   ├── menu_item_form.php   # Menu item add/edit form
│   ├── categories_handler.php # Category CRUD handler
│   ├── menu_items_handler.php # Menu item CRUD handler
│   ├── api_dashboard_stats.php # Dashboard stats API
│   └── header.php           # Admin header template
├── assets/
│   └── uploads/
│       └── images/
│           └── menu/        # Menu item images
├── database.sql             # Database schema
├── index.php               # Public menu page
├── api_menu.php           # Menu data API
├── login.php              # Login page
├── login_form.php         # Login form template
└── logout.php             # Logout handler
```

## Security Measures Implemented

### Authentication & Authorization
- Password hashing with Argon2ID (fallback to bcrypt)
- Session fixation prevention
- Role-based access control
- Session timeout (2 hours)

### Input Validation & Sanitization
- All inputs validated and sanitized
- SQL injection prevention with prepared statements
- XSS prevention with output escaping
- CSRF token validation for all forms

### File Upload Security
- MIME type validation
- File size restrictions (5MB max)
- Filename sanitization
- Content validation

### Rate Limiting & Monitoring
- Login attempt rate limiting
- Activity logging for audit trail
- IP address tracking

## Database Schema

### Main Tables
- `admin_users`: Admin user accounts
- `categories`: Food categories and subcategories
- `menu_items`: Menu items with all properties
- `audit_log`: Activity logging

## Usage

### Admin Usage
1. Login with default credentials
2. Manage categories from the "Categories" menu
3. Add/edit menu items with images
4. Monitor dashboard statistics

### Customer Usage
1. Browse categories
2. View menu items with prices and images
3. Add items to cart
4. See veg/non-veg tags and discounts

## Customization

### Styling
- Uses Tailwind CSS for styling
- Colors can be customized in the HTML files
- Responsive design works on all screen sizes

### Database Configuration
- Modify `config/Database.php` for different database settings
- Update `database.sql` for schema changes

## Production Deployment

### Security Checklist
- [ ] Change default admin password
- [ ] Set proper file permissions
- [ ] Configure HTTPS
- [ ] Set up database user with limited privileges
- [ ] Configure error logging
- [ ] Set up backup system

### Performance Optimization
- [ ] Enable database caching
- [ ] Optimize image sizes
- [ ] Use CDN for static assets
- [ ] Enable PHP OPcache

## Support

For issues or questions:
1. Check error logs
2. Verify database connection
3. Check file permissions
4. Review PHP version compatibility

## License

This project is for educational and commercial use. Modify as needed for your restaurant.