# Restaurant Delivery System - User Roles & Permissions

## 🎭 Role-Based Access Control

This document explains what each user type (Customer, Admin, Delivery Staff) can do in the restaurant delivery system.

---

## 👤 CUSTOMER ACTIONS & WORKFLOW

### 🏠 **Account Management**

#### **Registration**
```
Location: pages/register.php
├── Enter: Name, Email, Phone, Password
├── Validation: Email format, Phone format, Password strength
├── Creates: New record in users table
└── Sets: account_status = 'active'
```

#### **Login/Logout**
```
Location: pages/login.php
├── Enter: Email/Phone + Password
├── Validation: Check credentials
├── Sets: Session variables (user_id, user_name, etc.)
└── Redirect: Customer dashboard/home page
```

#### **Profile Management**
```
Location: pages/profile.php
├── View: Personal information
├── Edit: Name, Email, Phone
├── Add: Delivery addresses
├── Manage: Multiple delivery addresses
└── Set: Default delivery address
```

### 🛒 **Menu & Ordering**

#### **Browse Menu**
```
Location: pages/menu.php
├── View: All menu categories
├── Filter: By category, food type (veg/non-veg)
├── Search: Menu items by name
├── Sort: By price, popularity
└── View: Item details, images, prices
```

#### **Shopping Cart**
```
Location: pages/cart.php
├── Add: Items to cart from menu page
├── Update: Item quantities
├── Remove: Items from cart
├── View: Cart total, itemized list
├── Apply: Discount codes/coupons
└── Calculate: Subtotal, taxes, delivery fee
```

#### **Checkout Process**
```
Location: pages/checkout.php
├── Select: Delivery address
├── Choose: Payment method (COD/Online)
├── Enter: Special delivery instructions
├── Review: Order summary
├── Confirm: Payment details
└── Place: Final order
```

### 📦 **Order Management**

#### **View Orders**
```
Location: pages/order_history.php or pages/dashboard.php
├── List: All past and current orders
├── Filter: By date, status
├── View: Order details (items, prices)
├── Track: Real-time order status
├── Reorder: Previous orders
└── Cancel: Pending orders (before confirmation)
```

#### **Order Tracking**
```
Location: pages/order_tracking.php
├── View: Order status stages
├── See: Estimated delivery time
├── Track: Delivery partner location
├── Get: Delivery notifications
└── Communicate: With delivery partner
```

### ⭐ **Reviews & Feedback**

#### **Rate & Review**
```
Location: After order completion
├── Rate: 1-5 stars for items
├── Write: Comments about food
├── Rate: Delivery experience
├── Upload: Photos (optional)
└── Submit: Feedback to system
```

### 💳 **Payment Methods**

#### **Manage Payment**
```
Location: pages/payment_methods.php
├── Add: Credit/Debit cards
├── Save: UPI details
├── Set: Default payment method
├── View: Transaction history
└── Manage: Refund requests
```

---

## 🛡️ ADMIN ACTIONS & WORKFLOW

### 🔐 **Admin Authentication**

#### **Admin Login**
```
Location: admin/login.php
├── Enter: Username + Password
├── Access: Admin dashboard
├── Role: Super Admin / Admin
└── Session: Admin-specific variables
```

### 📊 **Dashboard & Analytics**

#### **View Statistics**
```
Location: admin/dashboard.php
├── View: Daily/Weekly/Monthly sales
├── Monitor: Order trends
├── Analyze: Customer behavior
├── Track: Delivery performance
├── See: Revenue reports
└── Export: Data for analysis
```

#### **Generate Reports**
```
Location: admin/reports_sales.php, admin/reports_delivery.php, admin/reports_customers.php
├── Create: Custom date range reports
├── Filter: By categories, items, customers
├── Download: PDF/Excel reports
├── Analyze: Profit margins
└── Track: KPIs and metrics
```

### 🍽️ **Menu Management**

#### **Categories Management**
```
Location: admin/categories.php
├── Create: New menu categories
├── Edit: Category names, descriptions
├── Organize: Sort order
├── Activate/Deactivate: Categories
├── Upload: Category images
└── Delete: Categories (with no items)
```

#### **Menu Items Management**
```
Location: admin/menu_items.php
├── Create: New menu items
├── Edit: Item details, prices, descriptions
├── Upload: Item images
├── Set: Food types (veg/non-veg/vegan)
├── Mark: Featured items
├── Manage: Availability status
├── Update: Pricing
├── Add: Nutritional info
└── Delete: Menu items
```

### 📋 **Order Management**

#### **View & Process Orders**
```
Location: admin/orders.php, admin/order_details.php
├── View: All incoming orders
├── Filter: By status, date, customer
├── Search: By order number, customer name
├── Accept/Reject: New orders
├── Assign: Delivery partners
├── Modify: Order details (if needed)
├── Process: Refunds
├── Handle: Customer complaints
└── Track: Order fulfillment
```

#### **Order Status Updates**
```
├── Pending → Confirmed
├── Confirmed → Preparing
├── Preparing → Ready for Pickup
├── Ready → Out for Delivery
├── Out for Delivery → Delivered
└── Any status → Cancelled
```

### 👥 **Customer Management**

#### **Customer Database**
```
Location: admin/customers.php, admin/customer_details.php
├── View: All customer profiles
├── Search: By name, email, phone
├── Filter: By registration date, order count
├── View: Customer order history
├── Edit: Customer information
├── Activate/Deactivate: Accounts
├── Handle: Customer complaints
├── Send: Promotional emails
└── Track: Customer loyalty
```

### 🚚 **Delivery Management**

#### **Delivery Staff**
```
Location: admin/delivery_staff.php, admin/delivery_staff_form.php
├── Add: New delivery partners
├── Edit: Staff details, contact info
├── Verify: Documents, licenses
├── Set: Delivery zones
├── Track: Performance metrics
├── Manage: Work schedules
├── Approve/Reject: Applications
├── View: Delivery history
├── Set: Earnings, commissions
└── Deactivate: Staff accounts
```

#### **Delivery Zones**
```
Location: admin/delivery_zones.php, admin/delivery_zone_form.php
├── Create: Delivery zones
├── Define: Geographic boundaries
├── Set: Delivery fees per zone
├── Assign: Staff to zones
├── Edit: Zone boundaries
├── Monitor: Zone performance
├── Add: Time estimates
└── Optimize: Delivery routes
```

### 💰 **Financial Management**

#### **Revenue & Payments**
```
├── Track: Daily revenue
├── Monitor: Payment methods
├── Process: Refunds
├── Settle: Partner payments
├── View: Transaction logs
├── Generate: Invoices
├── Manage: Taxes
└── Export: Financial data
```

### 🎯 **Promotions & Offers**

#### **Marketing Management**
```
├── Create: Discount offers
├── Set: Coupon codes
├── Schedule: Promotional periods
├── Target: Customer segments
├── Monitor: Offer performance
├── Send: Push notifications
├── Create: Loyalty programs
└── Track: ROI
```

### 🖼️ **Content Management**

#### **Gallery & Media**
```
├── Upload: Restaurant photos
├── Manage: Food gallery
├── Organize: Event photos
├── Update: Banners/promotions
├── Optimize: Image sizes
└── Delete: Outdated content
```

---

## 🏍️ DELIVERY STAFF ACTIONS & WORKFLOW

### 🔐 **Delivery Authentication**

#### **Staff Login**
```
Location: delivery_login_simple.php
├── Enter: Phone number + OTP/Password
├── Verify: Account credentials
├── Access: Delivery dashboard
└── Set: Delivery-specific session
```

### 👤 **Profile Management**

#### **Personal Information**
```
Location: delivery_profile.php
├── View: Personal details
├── Update: Name, email, phone
├── Manage: Vehicle information
├── Upload: License documents
├── Set: Availability status
├── Track: Performance metrics
├── View: Earnings history
└── Update: Working hours
```

### 📋 **Order Management**

#### **View Available Orders**
```
Location: delivery_dashboard.php
├── List: Orders in delivery zone
├── Filter: By distance, order value
├── View: Customer details
├── Check: Restaurant pickup location
├── See: Order items, special instructions
├── Calculate: Delivery earnings
└── Accept/Reject: Orders
```

#### **Order Acceptance**
```
├── Review: Order details
├── Check: Pickup location
├── Verify: Delivery address
├── Calculate: Route distance
├── Accept: Order assignment
├── Update: Order status = 'accepted'
└── Navigate: To restaurant
```

#### **Pickup Process**
```
├── Arrive: At restaurant
├── Update: Status = 'at_restaurant'
├── Verify: Order items
├── Report: Issues (missing items)
├── Confirm: Order pickup
├── Update: Status = 'picked_up'
└── Navigate: To customer location
```

#### **Delivery Process**
```
├── Navigate: Using GPS
├── Update: Real-time location
├── Communicate: With customer
├── Handle: Delivery delays
├── Arrive: At customer location
├── Confirm: Customer identity
├── Complete: Payment collection (if COD)
├── Update: Status = 'delivered'
└── Rate: Customer experience
```

### 📍 **Location Tracking**

#### **Real-time Tracking**
```
├── Share: GPS location
├── Update: Every few minutes
├── Report: Delivery delays
├── Navigate: Optimized routes
├── Avoid: Traffic/congestion
└── Inform: Customer of delays
```

### 📞 **Communication**

#### **Customer Interaction**
```
├── Call: Customer for directions
├── Message: Delivery updates
├── Report: Issues/delays
├── Confirm: Delivery instructions
├── Handle: Customer queries
├── Report: Order problems
└── Rate: Service experience
```

### 🏪 **Restaurant Communication**

#### **Restaurant Contact**
```
├── Confirm: Order readiness
├── Report: Pickup delays
├── Verify: Order accuracy
├── Handle: Missing items
├── Communicate: Special requests
└── Coordinate: Pickup timing
```

### 💰 **Earnings Management**

#### **Financial Tracking**
```
├── View: Daily earnings
├── Track: Order commissions
├── Monitor: Bonus earnings
├── Calculate: Weekly/monthly totals
├── View: Payment history
├── Download: Earnings statements
├── Request: Withdrawals
└── Track: Performance bonuses
```

### 📊 **Performance Metrics**

#### **Delivery Analytics**
```
├── View: Delivery times
├── Track: Customer ratings
├── Monitor: Order completion rate
├── Check: Distance traveled
├── Analyze: Efficiency metrics
├── Compare: With other drivers
├── Set: Performance goals
└── Earn: Achievement badges
```

---

## 🔐 ACCESS CONTROL MATRIX

| Action | Customer | Delivery Staff | Admin |
|--------|----------|----------------|-------|
| **Account Management** | ✅ | ✅ | ❌ |
| **View Menu** | ✅ | ✅ | ✅ |
| **Place Orders** | ✅ | ❌ | ❌ |
| **Track Own Orders** | ✅ | ❌ | ❌ |
| **Manage Menu Items** | ❌ | ❌ | ✅ |
| **Manage Customers** | ❌ | ❌ | ✅ |
| **Process Orders** | ❌ | ✅ | ✅ |
| **View All Orders** | ❌ | ❌ | ✅ |
| **Manage Delivery Staff** | ❌ | ❌ | ✅ |
| **View Financial Reports** | ❌ | ❌ | ✅ |
| **Accept Delivery Orders** | ❌ | ✅ | ❌ |
| **Update Delivery Status** | ❌ | ✅ | ✅ |
| **Location Tracking** | ❌ | ✅ | ❌ |
| **Rate Reviews** | ✅ | ✅ | ❌ |
| **System Settings** | ❌ | ❌ | ✅ |

---

## 🔄 CROSS-ROLE INTERACTIONS

### Customer ↔ Admin
```
├── Customer places order → Admin processes order
├── Customer complains → Admin handles resolution
├── Customer cancels order → Admin processes refund
├── Customer requests support → Admin provides assistance
└── Customer provides feedback → Admin analyzes data
```

### Customer ↔ Delivery Staff
```
├── Customer places order → Delivery staff accepts/delivers
├── Customer tracks order → Delivery staff updates location
├── Customer has special requests → Delivery staff accommodates
├── Customer rates delivery → Delivery staff performance rated
└── Customer pays COD → Delivery staff collects payment
```

### Admin ↔ Delivery Staff
```
├── Admin assigns zones → Delivery staff works in zones
├── Admin sets earnings → Delivery staff earns accordingly
├── Admin verifies documents → Delivery staff gets approved
├── Admin monitors performance → Delivery staff gets feedback
└── Admin handles disputes → Delivery staff gets resolution
```

---

## 📱 MOBILE-SPECIFIC ACTIONS

### Customer Mobile App
```
├── Push notifications for order updates
├── GPS-based restaurant discovery
├── QR code menu scanning
├── One-click reordering
├── Mobile payment integration
└── Real-time order tracking
```

### Delivery Mobile App
```
├── GPS navigation integration
├── In-app calling/messaging
├── Photo upload for proof of delivery
├── Earnings tracking dashboard
├── Work schedule management
└── Performance analytics
```

---

## 🚨 EMERGENCY & EXCEPTION HANDLING

### Customer Emergency Actions
```
├── Cancel order (before pickup)
├── Report food quality issues
├── Request refunds
├── Contact customer support
├── Report delivery problems
└── Emergency hotlines
```

### Admin Emergency Actions
```
├── Cancel orders system-wide
├── Suspend delivery partners
├── Handle mass refunds
├── Send emergency notifications
├── Manage system outages
└── Coordinate emergency response
```

### Delivery Staff Emergency Actions
```
├── Report delivery emergencies
├── Request order cancellation
├• Report vehicle problems
├── Request backup support
├── Handle customer emergencies
└── Contact supervisor immediately
```

---

## 📈 PERFORMANCE & REWARDS

### Customer Rewards
```
├── Loyalty points for orders
├── Referral bonuses
├── Special member discounts
├── Birthday rewards
├── Milestone achievements
└── VIP customer benefits
```

### Delivery Staff Incentives
```
├── Per-order delivery fees
├── Distance-based bonuses
├── Time-based incentives
├── Customer rating rewards
├── Monthly performance bonuses
└── Referral bonuses for new drivers
```

### Admin Responsibilities
```
├── Monitor system performance
├• Ensure customer satisfaction
├• Maintain service quality
├• Optimize operational costs
├• Train and manage staff
└• Implement business strategies
```

---

*Last Updated: December 30, 2024*  
*System: Restaurant Delivery Management*