# CSRF Protection - Hidden Input Fields Explained

## 🔒 What is CSRF?

CSRF (Cross-Site Request Forgery) is a type of web security vulnerability where an attacker tricks a user into performing actions on a website without their knowledge or consent.

### **How CSRF Attack Works:**
```
1. User logs into yourrestaurant.com (legitimate site)
2. User visits malicious.com (evil site)
3. malicious.com has hidden form that submits to yourrestaurant.com
4. Browser automatically includes user's cookies
5. User accidentally performs action (like changing password) without knowing
```

---

## 🛡️ Why Use Hidden CSRF Token?

The hidden input field prevents CSRF attacks by ensuring that:
1. **Requests come from your website** (not external sites)
2. **Forms are submitted by genuine users** (not automated attacks)
3. **Each form submission is unique** (prevents replay attacks)

### **The Hidden Input Explained:**
```html
<input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
```

**Why it's `type="hidden"`:**
- ✅ User shouldn't see or modify the token
- ✅ Token is automatically submitted with form
- ✅ No visual clutter for users
- ✅ Security happens behind the scenes

---

## 🔧 How CSRF Protection Works

### **Step-by-Step Process:**

#### 1. **Token Generation (Server-Side)**
```php
// In Security class
public static function generateCSRFToken() {
    // Generate random, unique token
    $token = bin2hex(random_bytes(32));
    
    // Store in session for verification
    $_SESSION['csrf_token'] = $token;
    
    return $token;
}
```

#### 2. **Form Rendering (Client-Side)**
```php
<form method="POST" action="process_order.php">
    <!-- Visible form fields -->
    <input type="text" name="name" required>
    <input type="email" name="email" required>
    
    <!-- HIDDEN SECURITY FIELD -->
    <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
    
    <button type="submit">Submit Order</button>
</form>
```

#### 3. **Form Submission (To Server)**
```http
POST /process_order.php HTTP/1.1
Host: yourrestaurant.com
Cookie: PHPSESSID=abc123...

name=John+Doe&email=john@example.com&csrf_token=abc123xyz789...
```

#### 4. **Token Verification (Server-Side)**
```php
// In process_order.php
public static function validateCSRFToken($token) {
    // Check if token exists in session
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    
    // Compare submitted token with session token
    return hash_equals($_SESSION['csrf_token'], $token);
}

// Usage
if (!Security::validateCSRFToken($_POST['csrf_token'])) {
    die('CSRF token validation failed!');
}

// Continue processing the form
```

---

## 📚 Real-World Examples in Your System

### **1. Customer Registration Form**
```php
<form method="POST" action="auth/register_process.php">
    <input type="text" name="name" placeholder="Full Name">
    <input type="email" name="email" placeholder="Email">
    <input type="password" name="password" placeholder="Password">
    
    <!-- SECURITY: Prevent fake registrations -->
    <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
    
    <button type="submit">Register</button>
</form>
```

### **2. Order Placement**
```php
<form method="POST" action="api/place_order.php">
    <input type="hidden" name="total_amount" value="25.99">
    <input type="hidden" name="delivery_address_id" value="123">
    
    <!-- SECURITY: Prevent fake orders -->
    <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
    
    <button type="submit">Place Order</button>
</form>
```

### **3. Admin Password Change**
```php
<form method="POST" action="admin/change_password.php">
    <input type="password" name="old_password" required>
    <input type="password" name="new_password" required>
    
    <!-- SECURITY: Critical action - must be protected -->
    <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
    
    <button type="submit">Change Password</button>
</form>
```

### **4. Delivery Staff Profile Update**
```php
<form method="POST" action="delivery_profile.php">
    <input type="text" name="name" value="John Doe">
    <input type="email" name="email" value="john@example.com">
    
    <!-- SECURITY: Prevent profile hijacking -->
    <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
    
    <button type="submit">Update Profile</button>
</form>
```

---

## 🎯 Why NOT Use Other Methods?

### **Visible Input Field:**
```html
<!-- BAD IDEA: User can see and modify -->
<input type="text" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
```
❌ User might accidentally modify token
❌ Looks unprofessional
❌ Confuses users with security jargon

### **JavaScript Variable:**
```javascript
// BAD IDEA: Not submitted automatically
let csrfToken = "<?= Security::generateCSRFToken() ?>";
```
❌ Requires extra JavaScript to include in requests
❌ Can be accessed by malicious scripts
❌ More complex to implement

### **Session Only:**
```php
// BAD IDEA: No verification token
// Only rely on session cookie
```
❌ Doesn't prevent CSRF attacks
❌ Same vulnerability we're trying to fix

---

## 🛡️ Advanced CSRF Protection Features

### **Token Expiration**
```php
public static function generateCSRFToken($expireMinutes = 60) {
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $token;
    $_SESSION['csrf_token_expire'] = time() + ($expireMinutes * 60);
    return $token;
}

public static function validateCSRFToken($token) {
    // Check if token exists
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    
    // Check if token expired
    if (isset($_SESSION['csrf_token_expire']) && 
        time() > $_SESSION['csrf_token_expire']) {
        return false;
    }
    
    // Validate token
    return hash_equals($_SESSION['csrf_token'], $token);
}
```

### **One-Time Use Tokens**
```php
public static function generateOneTimeCSRFToken() {
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_tokens'][$token] = time();
    return $token;
}

public static function validateOneTimeCSRFToken($token) {
    if (!isset($_SESSION['csrf_tokens'][$token])) {
        return false;
    }
    
    // Remove token after use (prevents replay)
    unset($_SESSION['csrf_tokens'][$token]);
    return true;
}
```

### **Action-Specific Tokens**
```php
// Different tokens for different actions
<form action="change_password.php">
    <input type="hidden" name="csrf_token_password" 
           value="<?= Security::generateCSRFToken('password') ?>">
</form>

<form action="update_profile.php">
    <input type="hidden" name="csrf_token_profile" 
           value="<?= Security::generateCSRFToken('profile') ?>">
</form>
```

---

## 🔍 Where to Use CSRF Protection

### **ALWAYS Protect:**
✅ **Form submissions** (POST requests)
✅ **API calls that modify data**
✅ **Authentication actions** (login, register, logout)
✅ **Password changes**
✅ **Email address changes**
✅ **Order placement**
✅ **Admin actions** (delete, update, create)
✅ **Payment processing**
✅ **Profile updates**

### **Usually NOT Needed:**
❌ **GET requests** (reading data)
❌ **Public API endpoints** (no authentication)
❌ **Search functions** (read-only)
❌ **Content viewing** (menus, items, pages)

---

## ⚡ Performance Considerations

### **Token Generation Cost:**
```php
// This is expensive (cryptographically secure)
$token = bin2hex(random_bytes(32)); // ~0.1ms per token
```

### **Optimization Strategies:**
```php
// 1. Generate once per session (if security requirements allow)
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$token = $_SESSION['csrf_token'];

// 2. Use faster random generation for non-critical forms
$token = uniqid() . mt_rand(); // Faster but less secure

// 3. Cache tokens for AJAX-heavy pages
if (!isset($_SESSION['csrf_cache'])) {
    $_SESSION['csrf_cache'] = bin2hex(random_bytes(32));
}
$token = $_SESSION['csrf_cache'];
```

---

## 🐛 Common CSRF Implementation Mistakes

### **Mistake 1: Missing Token Verification**
```php
// BAD: Form has token but doesn't verify
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Process form without checking CSRF token
    processData($_POST); // VULNERABLE!
}
```

### **Mistake 2: Inconsistent Token Names**
```php
<!-- Form uses 'csrf_token' -->
<input type="hidden" name="csrf_token" value="<?= $token ?>">

<!-- Verification uses 'token' -->
<?php
if ($_POST['token'] !== $_SESSION['csrf_token']) { // WRONG NAME!
```

### **Mistake 3: Same Token Across Forms**
```php
<!-- BAD: Same token for all forms -->
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

<!-- BETTER: Different tokens for different forms -->
<input type="hidden" name="csrf_token_order" value="<?= generateToken('order') ?>">
<input type="hidden" name="csrf_token_profile" value="<?= generateToken('profile') ?>">
```

### **Mistake 4: AJAX Requests Without CSRF**
```javascript
// BAD: AJAX without CSRF protection
fetch('/api/update_profile', {
    method: 'POST',
    body: JSON.stringify(data)
});

// GOOD: Include CSRF in AJAX
fetch('/api/update_profile', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': document.querySelector('[name="csrf_token"]').value
    },
    body: JSON.stringify(data)
});
```

---

## 📋 Implementation Checklist

### **For Each Form:**
- [ ] Add hidden CSRF token input
- [ ] Generate token on server side
- [ ] Store token in session
- [ ] Verify token on form submission
- [ ] Clear token after successful submission (if one-time use)
- [ ] Regenerate token for next form

### **For AJAX Requests:**
- [ ] Include CSRF token in request headers
- [ ] Verify token on server side
- [ ] Handle token expiration gracefully
- [ ] Refresh token after failed attempts

### **For API Endpoints:**
- [ ] Check CSRF token for state-changing requests
- [ ] Skip CSRF for public read-only endpoints
- [ ] Log CSRF validation failures
- [ ] Return appropriate error messages

---

## 🎓 Summary: Why Hidden is Right Choice

### **Hidden Input = Perfect Because:**
1. **Invisible to users** → No confusion
2. **Auto-submitted** → No extra JavaScript needed
3. **Secure** → Can't be easily modified by users
4. **Simple** → Easy to implement consistently
5. **Standard** -> Industry best practice
6. **Reliable** → Works even with JavaScript disabled

### **Security Benefits:**
- ✅ Prevents unauthorized form submissions
- ✅ Stops cross-site request forgery attacks
- ✅ Verifies request legitimacy
- ✅ Protects sensitive user actions
- ✅ Maintains system integrity

### **User Experience Benefits:**
- ✅ No visual clutter
- ✅ No extra steps for users
- ✅ Works on all devices
- ✅ No JavaScript dependency
- ✅ Seamless protection

---

*Remember: The hidden CSRF token field is your silent guardian, working invisibly to protect every form submission in your restaurant delivery system!* 🛡️

---

*Last Updated: December 30, 2024*  
*Security Best Practices for Web Applications*