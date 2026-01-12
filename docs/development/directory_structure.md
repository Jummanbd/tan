# 🏗️ Professional Directory Structure

## 📁 Project Organization

The Restaurant Delivery System follows a clean, professional architecture based on MVC pattern with separation of concerns.

---

## 🎯 Directory Structure Overview

```
restsix/
├── 📁 src/                           # Application source code
│   ├── 📁 Controllers/               # MVC Controllers
│   │   ├── BaseController.php        # Base controller with common functionality
│   │   ├── AuthController.php        # Authentication logic
│   │   ├── MenuController.php        # Menu management
│   │   ├── OrderController.php       # Order processing
│   │   ├── AdminController.php       # Admin panel logic
│   │   ├── DeliveryController.php    # Delivery management
│   │   └── APIController.php          # API endpoints handler
│   │
│   ├── 📁 Models/                     # MVC Models
│   │   ├── BaseModel.php             # Base model with common functionality
│   │   ├── User.php                  # User model
│   │   ├── MenuItem.php              # Menu item model
│   │   ├── Category.php              # Category model
│   │   ├── Order.php                 # Order model
│   │   ├── Cart.php                  # Cart model
│   │   ├── DeliveryStaff.php         # Delivery staff model
│   │   └── AuditLog.php              # Audit logging model
│   │
│   ├── 📁 Views/                      # MVC Views
│   │   ├── layouts/                  # Layout templates
│   │   │   ├── main.php             # Main layout
│   │   │   ├── admin.php             # Admin layout
│   │   │   └── auth.php              # Auth layout
│   │   ├── components/               # Reusable components
│   │   │   ├── header.php            # Header component
│   │   │   ├── footer.php            # Footer component
│   │   │   ├── sidebar.php           # Sidebar component
│   │   │   └── navbar.php            # Navigation component
│   │   ├── pages/                    # Page views
│   │   │   ├── home.php              # Home page
│   │   │   ├── menu.php              # Menu page
│   │   │   ├── cart.php              # Cart page
│   │   │   ├── checkout.php          # Checkout page
│   │   │   └── profile.php           # User profile
│   │   ├── admin/                    # Admin views
│   │   │   ├── dashboard.php         # Admin dashboard
│   │   │   ├── menu_management.php   # Menu management
│   │   │   ├── order_management.php  # Order management
│   │   │   └── user_management.php   # User management
│   │   ├── delivery/                 # Delivery views
│   │   │   ├── dashboard.php         # Delivery dashboard
│   │   │   ├── orders.php            # Delivery orders
│   │   │   └── profile.php           # Delivery profile
│   │   └── auth/                     # Authentication views
│   │       ├── login.php             # Login page
│   │       ├── register.php          # Registration page
│   │       └── reset_password.php    # Password reset
│   │
│   ├── 📁 Middleware/                 # HTTP Middleware
│   │   ├── AuthMiddleware.php        # Authentication middleware
│   │   ├── CorsMiddleware.php         # CORS handling
│   │   ├── RateLimitMiddleware.php    # Rate limiting
│   │   ├── SecurityMiddleware.php     # Security headers
│   │   └── ValidationMiddleware.php   # Input validation
│   │
│   ├── 📁 Services/                   # Business logic services
│   │   ├── AuthService.php           # Authentication service
│   │   ├── OrderService.php          # Order processing service
│   │   ├── PaymentService.php         # Payment processing
│   │   ├── EmailService.php          # Email notifications
│   │   ├── SMSService.php             # SMS notifications
│   │   ├── FileUploadService.php     # File handling
│   │   ├── CacheService.php          # Caching service
│   │   └── NotificationService.php   # Push notifications
│   │
│   └── 📁 Helpers/                    # Utility helpers
│       ├── SecurityHelper.php        # Security utilities
│       ├── ValidationHelper.php      # Validation helpers
│       ├── DateHelper.php            # Date/time utilities
│       ├── StringHelper.php          # String utilities
│       ├── ArrayHelper.php           # Array utilities
│       └── FileHelper.php            # File utilities
│
├── 📁 public/                         # Web-accessible files
│   ├── index.php                     # Application entry point
│   ├── .htaccess                     # Apache configuration
│   ├── css/                          # CSS files
│   │   ├── main.css                 # Main stylesheet
│   │   ├── admin.css                # Admin styles
│   │   └── components/              # Component styles
│   ├── js/                           # JavaScript files
│   │   ├── main.js                  # Main JavaScript
│   │   ├── cart.js                  # Cart functionality
│   │   ├── menu.js                  # Menu interactions
│   │   ├── auth.js                  # Authentication scripts
│   │   └── components/              # Component scripts
│   ├── images/                       # Static images
│   │   ├── logo/                    # Logo files
│   │   ├── icons/                   # Icon files
│   │   └── placeholders/            # Placeholder images
│   └── uploads/                      # User uploads
│       ├── menu/                    # Menu item images
│       ├── profiles/                # User avatars
│       └── documents/               # User documents
│
├── 📁 config/                         # Configuration files
│   ├── config.php                    # Main configuration
│   ├── database.php                 # Database configuration
│   ├── app.php                      # Application settings
│   ├── security.php                 # Security settings
│   ├── email.php                    # Email configuration
│   ├── payment.php                  # Payment gateway settings
│   ├── env/                         # Environment-specific configs
│   │   ├── local.php               # Local development
│   │   ├── staging.php             # Staging environment
│   │   └── production.php          # Production environment
│   └── constants.php                # Application constants
│
├── 📁 database/                       # Database files
│   ├── migrations/                   # Database migrations
│   │   ├── 001_create_users_table.php
│   │   ├── 002_create_menu_items_table.php
│   │   └── 003_create_orders_table.php
│   ├── seeds/                        # Database seeders
│   │   ├── users_seed.php
│   │   ├── menu_seed.php
│   │   └── categories_seed.php
│   ├── schema.sql                    # Complete database schema
│   └── procedures/                   # Stored procedures
│
├── 📁 storage/                        # Application storage
│   ├── logs/                         # Application logs
│   │   ├── app.log                  # Application log
│   │   ├── error.log                # Error log
│   │   ├── access.log               # Access log
│   │   └── security.log             # Security events
│   ├── cache/                        # Cache storage
│   │   ├── sessions/                # Session files
│   │   ├── views/                   # View cache
│   │   └── data/                    # Application cache
│   └── backups/                      # Database backups
│
├── 📁 tests/                          # Test files
│   ├── unit/                         # Unit tests
│   │   ├── models/                  # Model tests
│   │   ├── controllers/             # Controller tests
│   │   └── services/                # Service tests
│   ├── integration/                  # Integration tests
│   │   ├── database/                # Database tests
│   │   ├── api/                     # API tests
│   │   └── auth/                    # Authentication tests
│   ├── feature/                      # Feature tests
│   │   ├── ordering/                # Ordering workflow tests
│   │   ├── delivery/                # Delivery workflow tests
│   │   └── admin/                   # Admin functionality tests
│   ├── fixtures/                     # Test fixtures
│   └── bootstrap.php                 # Test bootstrap
│
├── 📁 docs/                           # Documentation
│   ├── api/                          # API documentation
│   │   ├── endpoints.md             # API endpoints
│   │   ├── authentication.md        # Auth API
│   │   └── examples.md              # Usage examples
│   ├── user/                         # User documentation
│   │   ├── installation.md          # Installation guide
│   │   ├── configuration.md         # Configuration guide
│   │   ├── deployment.md            # Deployment guide
│   │   └── troubleshooting.md        # Troubleshooting
│   ├── development/                  # Development docs
│   │   ├── contributing.md          # Contribution guide
│   │   ├── coding_standards.md      # Coding standards
│   │   ├── testing.md               # Testing guidelines
│   │   └── architecture.md          # Architecture overview
│   ├── security/                     # Security documentation
│   │   ├── safe.md                  # Security implementation
│   │   ├── audit.md                 # Security audit
│   │   └── incident_response.md     # Incident response
│   └── database/                     # Database documentation
│       ├── schema.md                # Database schema
│       ├── relationships.md         # Data relationships
│       └── migrations.md            # Migration guide
│
├── 📁 vendor/                         # Composer dependencies
├── 📁 bin/                            # Executable scripts
│   ├── console.php                   # CLI console
│   ├── deploy.sh                    # Deployment script
│   └── backup.sh                    # Backup script
├── 📁 scripts/                        # Utility scripts
│   ├── setup.php                    # Application setup
│   ├── migrate.php                  # Database migration
│   ├── seed.php                     # Database seeding
│   └── clear_cache.php              # Cache clearing
│
├── 📄 composer.json                   # PHP dependencies
├── 📄 package.json                   # Node.js dependencies
├── 📄 .env.example                   # Environment variables example
├── 📄 .gitignore                      # Git ignore rules
├── 📄 README.md                       # Project documentation
├── 📄 CHANGELOG.md                   # Version history
└── 📄 LICENSE                         # License file
```

---

## 🎯 Benefits of This Structure

### 🔧 **Maintainability**
- Clear separation of concerns
- Logical grouping of related files
- Easy to locate and modify code

### 🚀 **Scalability**
- Modular architecture supports growth
- Easy to add new features
- Supports team collaboration

### 🛡️ **Security**
- Sensitive files outside web root
- Proper file permissions
- Secure access patterns

### 🧪 **Testing**
- Organized test structure
- Separate test environments
- Comprehensive test coverage

### 📚 **Documentation**
- Well-documented codebase
- Clear API documentation
- User guides and tutorials

---

## 🔄 File Naming Conventions

### **PHP Classes**
- PascalCase: `UserController.php`, `OrderService.php`
- Base classes: `BaseController.php`, `BaseModel.php`
- Interfaces: `AuthInterface.php`, `PaymentInterface.php`

### **Views**
- Snake_case: `order_management.php`, `user_profile.php`
- Partials: `_header.php`, `_sidebar.php`
- Components: `cart_widget.php`, `menu_card.php`

### **Configuration**
- Descriptive names: `database.php`, `email_config.php`
- Environment: `local.php`, `production.php`

### **Tests**
- Test classes: `UserControllerTest.php`, `OrderServiceTest.php`
- Test methods: `testUserLogin()`, `testOrderCreation()`

---

## 📋 Migration from Current Structure

### **Phase 1: Create New Structure**
- Create all directories
- Set up autoloader
- Create base classes

### **Phase 2: Move Core Files**
- Migrate configuration
- Move core classes
- Update includes

### **Phase 3: Refactor Code**
- Implement MVC pattern
- Create controllers
- Refactor views

### **Phase 4: Update Paths**
- Update all file references
- Test functionality
- Update documentation

---

## 🚀 Quick Start Commands

```bash
# Setup application
php scripts/setup.php

# Run database migrations
php scripts/migrate.php

# Seed database
php scripts/seed.php

# Clear cache
php scripts/clear_cache.php

# Run tests
vendor/bin/phpunit

# Deploy to production
bash bin/deploy.sh production
```

---

*Last Updated: January 9, 2026*  
*Architecture Version: 2.0*  
*Status: Implementation Ready*