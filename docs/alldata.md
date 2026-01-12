# Restaurant Delivery System - Data Connections & Relationships

## 🏗️ System Architecture Overview

This document explains how all components connect to each other in your restaurant delivery system.

---

## 📊 Database Schema & Connections

### Core Tables Structure

```
users ────────┐
             ├─── user_addresses ────────┐
             │                           │
             │                           │
orders ──────┴─── order_items ────────┬─── menu_items ─── menu_categories
             │                         │
             │                         │
             └─── order_tracking ─────┘
             │
             ├─── delivery_staff
             │
             └─── reviews
```

### Detailed Table Relationships

#### 1. **Customer Management**
```sql
users
├── id (PRIMARY KEY)
├── name, email, phone
├── password_hash
└── account_status

user_addresses
├── id (PRIMARY KEY)
├── user_id → users.id (FOREIGN KEY)
├── address_type, address_line1
└── is_default
```

**Connection**: `user_addresses.user_id` links to `users.id` - One user can have multiple delivery addresses.

#### 2. **Order Management**
```sql
orders
├── id (PRIMARY KEY)
├── user_id → users.id (FOREIGN KEY)
├── delivery_address_id → user_addresses.id (FOREIGN KEY)
├── order_status, payment_status
└── total_amount

order_items
├── id (PRIMARY KEY)
├── order_id → orders.id (FOREIGN KEY)
├── item_id → menu_items.id (FOREIGN KEY)
├── quantity, unit_price
└── total_price
```

**Connection**: 
- `orders.user_id` → `users.id` (who placed the order)
- `orders.delivery_address_id` → `user_addresses.id` (where to deliver)
- `order_items.order_id` → `orders.id` (items in an order)
- `order_items.item_id` → `menu_items.id` (what was ordered)

#### 3. **Menu Management**
```sql
menu_categories
├── id (PRIMARY KEY)
├── name, description
└── sort_order

menu_items
├── id (PRIMARY KEY)
├── category_id → menu_categories.id (FOREIGN KEY)
├── name, price, food_type
├── is_featured, is_available
└── image_url
```

**Connection**: `menu_items.category_id` → `menu_categories.id` (menu items belong to categories)

---

## 🔌 API Connections

### API Endpoints & Their Dependencies

#### 1. **Customer APIs**
```
api_menu.php
├── Requires: Database connection
├── Queries: menu_categories, menu_items
└── Returns: JSON with menu data

api_orders.php
├── Requires: Auth (user session)
├── Queries: orders, order_items, menu_items
└── Returns: User's order history

api/add_to_cart.php
├── Requires: Auth (user session)
├── Uses: Cart class
└── Updates: cart_items table
```

#### 2. **Delivery APIs**
```
api_delivery_orders.php
├── Requires: Auth (delivery staff session)
├── Queries: orders, order_tracking, delivery_staff
└── Returns: Available orders for delivery
```

---

## 🗂️ File Structure Connections

### 1. **Authentication Flow**
```
login.php (Customer Login)
├── Calls: auth/login_process.php
├── Uses: classes/Auth.php
├── Validates: classes/Security.php
└── Redirects: pages/dashboard.php

delivery_login.php (Delivery Staff)
├── Calls: delivery_login_simple.php
├── Validates: delivery_staff table
└── Redirects: delivery_dashboard.php

admin/login.php (Admin)
├── Uses: includes/Auth.php
├── Validates: admin_users table
└── Redirects: admin/dashboard.php
```

### 2. **Page Dependencies**
```
pages/index.php (Home Page)
├── Requires: config/config.php
├── Uses: classes/Database.php
├── Queries: menu_categories, menu_items
└── Displays: Featured items and categories

pages/cart.php
├── Requires: classes/Cart.php
├── Uses: classes/Auth.php (user session)
├── Queries: cart_items, menu_items
└── Processes: Add/remove items

pages/checkout.php
├── Requires: user_addresses
├── Uses: orders table
└── Creates: New order + order_items
```

---

## 🎯 Class Dependencies

### Core Classes & Their Connections

#### 1. **Database Class**
```
classes/Database.php
├── Connects to: MySQL using config.php
├── Provides: PDO connection
└── Used by: All other classes (Auth, Cart, etc.)
```

#### 2. **Auth Class**
```
classes/Auth.php
├── Requires: Database, Security classes
├── Manages: sessions for customers
├── Validates: users table
└── Provides: login(), register(), logout(), isLoggedIn()
```

#### 3. **Security Class**
```
classes/Security.php
├── Provides: sanitizeInput(), validateEmail()
├── Handles: password hashing, CSRF tokens
├── Validates: input data
└── Protects: Against XSS, SQL injection
```

#### 4. **Cart Class**
```
classes/Cart.php
├── Requires: Database, Auth classes
├── Manages: cart_items table
├── Processes: add, update, remove items
└── Calculates: totals, discounts
```

---

## 🔄 Session Management

### Session Variables & Their Flow

#### Customer Session
```php
$_SESSION['user_id']      → users.id
$_SESSION['user_name']    → users.name
$_SESSION['user_email']   → users.email
$_SESSION['user_phone']   → users.phone
$_SESSION['login_time']   → Security timeout
```

#### Delivery Staff Session
```php
$_SESSION['delivery_staff_id'] → delivery_staff.id
$_SESSION['delivery_name']     → delivery_staff.name
$_SESSION['delivery_phone']    → delivery_staff.phone
```

#### Admin Session
```php
$_SESSION['admin_id']      → admin_users.id
$_SESSION['admin_username'] → admin_users.username
$_SESSION['admin_role']    → admin_users.role
```

---

## 📱 User Journey & Data Flow

### Customer Order Journey
```
1. Browse Menu (pages/menu.php)
   └── Queries: menu_categories, menu_items

2. Add to Cart (api/add_to_cart.php)
   └── Updates: cart_items table

3. View Cart (pages/cart.php)
   └── Queries: cart_items, menu_items
   └── Uses: Cart class

4. Checkout (pages/checkout.php)
   └── Queries: user_addresses
   └── Creates: orders, order_items

5. Payment Process
   └── Updates: orders.payment_status

6. Order Confirmation
   └── Redirects: pages/dashboard.php
   └── Queries: orders, order_tracking
```

### Delivery Staff Journey
```
1. Login (delivery_login_simple.php)
   └── Validates: delivery_staff table

2. Dashboard (delivery_dashboard.php)
   └── Queries: orders, order_tracking
   └── Updates: order_status

3. Accept Order
   └── Creates: order_tracking records
   └── Updates: orders.delivery_staff_id

4. Update Location (Optional)
   └── Updates: order_tracking.location_lat/lng

5. Complete Delivery
   └── Updates: orders.order_status = 'delivered'
```

### Admin Journey
```
1. Login (admin/login.php)
   └── Validates: admin_users table

2. Dashboard (admin/dashboard.php)
   └── Queries: All tables for statistics

3. Manage Menu
   └── Updates: menu_categories, menu_items

4. Manage Orders
   └── Queries/Updates: orders, order_items

5. Manage Delivery Staff
   └── Updates: delivery_staff, delivery_zones
```

---

## 🗃️ Configuration Connections

### Config File Dependencies
```
config/config.php
├── Defines: DB_HOST, DB_NAME, DB_USER, DB_PASS
├── Sets: Security constants, upload paths
├── Used by: All PHP files
└── Connects: MySQL database
```

### Include Path Structure
```
Root Directory
├── config/          → Database & app configuration
├── classes/         → Core PHP classes (Auth, Database, Security, Cart)
├── includes/        → Shared includes (Auth for admin, OrderHelpers)
├── pages/           → Customer-facing pages
├── admin/           → Admin panel pages
├── auth/            → Authentication scripts
├── api/             → API endpoints
└── delivery_*       → Delivery system files
```

---

## 🔍 Debugging Connections

### Common Connection Issues

1. **Database Connection Failed**
   - Check: config/config.php credentials
   - Verify: MySQL server running
   - Test: Database exists

2. **Session Not Working**
   - Check: session_start() called before headers
   - Verify: Session cookies enabled
   - Test: Session write permissions

3. **File Not Found Errors**
   - Check: Include paths relative to file location
   - Verify: File exists in expected directory
   - Test: Path case sensitivity

4. **Permission Denied**
   - Check: User account_status = 'active'
   - Verify: Correct session variables set
   - Test: Role-based permissions

---

## 📊 Summary Chart

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Frontend      │    │   Backend       │    │   Database      │
│                 │    │                 │    │                 │
│ pages/index.php │◄──►│ api_menu.php    │◄──►│ menu_items      │
│ pages/cart.php  │◄──►│ api/add_cart.php│◄──►│ cart_items      │
│ pages/login.php │◄──►│ auth/login.php  │◄──►│ users           │
└─────────────────┘    └─────────────────┘    └─────────────────┘
         │                       │                       │
         ▼                       ▼                       ▼
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Admin Panel   │    │   APIs          │    │   Tables        │
│                 │    │                 │    │                 │
│ admin/dashboard │◄──►│ admin/api_stats │◄──►│ orders          │
│ admin/menu.php  │◄──►│ admin/menu_handler│◄──►│ menu_categories │
│ admin/orders.php│◄──►│ api_orders.php  │◄──►│ order_tracking  │
└─────────────────┘    └─────────────────┘    └─────────────────┘
```

This document provides a comprehensive view of how all components in your restaurant delivery system are interconnected. Use this as a reference when debugging or adding new features.

---

*Last Updated: December 30, 2024*  
*System: Restaurant Delivery Management*