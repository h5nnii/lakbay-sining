# 👨‍💻 Developer Guide - Cultural Preservation Platform

## Overview

This guide is for developers who need to understand, maintain, or extend the Cultural Preservation Platform dashboard system.

---

## Table of Contents

1. [Architecture Overview](#architecture-overview)
2. [Code Structure](#code-structure)
3. [How to Add a New Module](#how-to-add-a-new-module)
4. [Database Operations](#database-operations)
5. [Authentication & Authorization](#authentication--authorization)
6. [Frontend Development](#frontend-development)
7. [Best Practices](#best-practices)
8. [Common Tasks](#common-tasks)
9. [Troubleshooting](#troubleshooting)
10. [Code Examples](#code-examples)

---

## Architecture Overview

### Three-Tier Architecture

```
┌─────────────────────────────────────────────────────┐
│           PRESENTATION LAYER                        │
│  (HTML5/CSS3/JavaScript - /admin/*.php)            │
└──────────────────────┬──────────────────────────────┘
                       │ HTTP Request/Response
┌──────────────────────▼──────────────────────────────┐
│       APPLICATION LAYER                             │
│  (PHP OOP - /models/*.php)                          │
│  - Auth.php                                         │
│  - BaseModel.php (extends all models)               │
│  - Specific Models (User, Artist, etc.)             │
└──────────────────────┬──────────────────────────────┘
                       │ PDO Queries
┌──────────────────────▼──────────────────────────────┐
│          DATA LAYER                                 │
│  (MySQL Database)                                   │
│  - 11 tables with relationships                     │
└─────────────────────────────────────────────────────┘
```

### File Organization

```
/admin/          - Presentation layer (UI pages)
/models/         - Application layer (business logic)
/config/         - Configuration & database connection
/assets/         - Static files (CSS, JS, images)
/database/       - Database schema
/controllers/    - Ready for future expansion
/views/          - Ready for template expansion
```

---

## Code Structure

### BaseModel.php - Foundation Class

All models inherit from `BaseModel`:

```php
class User extends BaseModel {
    public function getAllUsers($page = 1, $limit = 10) {
        // Inherited methods available:
        // - $this->sanitize()
        // - $this->sanitizeArray()
        // - $this->validate()
        // - $this->response()
        // - $this->paginate()
        // - $this->db (PDO instance)
    }
}
```

### Key Methods in BaseModel

```php
// Data sanitization
sanitize($input);                    // Single input
sanitizeArray($data);               // Multiple inputs

// Validation
validate($data, $rules);            // Validate array against rules

// Response formatting
response($success, $message, $data); // Standard response

// Pagination
paginate($query, $page, $limit);    // Auto pagination

// Database access
$this->db->prepare($query);         // PDO database
```

### Auth.php - Authentication

```php
// Login
Auth::login($email, $password);

// Check role
Auth::isRole('Super Administrator');
Auth::requireSuperAdmin();

// Session management
Auth::verifySession();
Auth::changePassword($oldPass, $newPass);
```

---

## How to Add a New Module

### Step 1: Create a Model Class

Create `models/NewModule.php`:

```php
<?php

require_once __DIR__ . '/BaseModel.php';

class NewModule extends BaseModel {
    
    public function getAllItems($page = 1, $limit = 10) {
        try {
            $query = "SELECT * FROM tbl_new_module ORDER BY id DESC";
            $pagination = $this->paginate($query, $page, $limit);
            $stmt = $this->db->prepare($pagination['query']);
            $stmt->execute();
            
            return $this->response(true, 'Items retrieved', [
                'items' => $stmt->fetchAll(),
                'pagination' => [
                    'page' => $pagination['page'],
                    'limit' => $pagination['limit'],
                    'total' => $pagination['total'],
                    'pages' => $pagination['pages']
                ]
            ]);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }
    
    public function createItem($data) {
        try {
            // Validation
            $rules = [
                'title' => 'required|min:3|max:100',
                'description' => 'required|min:10'
            ];
            $validation = $this->validate($data, $rules);
            if (!$validation['valid']) {
                return $this->response(false, 'Validation failed', $validation['errors']);
            }
            
            // Insert
            $stmt = $this->db->prepare("
                INSERT INTO tbl_new_module (title, description, created_by)
                VALUES (?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $this->sanitize($data['title']),
                $this->sanitize($data['description']),
                $_SESSION['user_id']
            ]);
            
            return $this->response($result, 'Item created successfully');
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }
}
```

### Step 2: Create Admin Page

Create `admin/new_module.php`:

```php
<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/NewModule.php';

// Verify authentication
Auth::verifySession();
Auth::requireSuperAdmin();

// Get page
$page = $_GET['page'] ?? 1;
$newModule = new NewModule();

// Get all items
$response = $newModule->getAllItems($page, 10);

include 'header.php';
?>

<main class="main-content">
    <div class="page-header">
        <h1>Module Name</h1>
        <button class="btn btn-primary" onclick="createItemForm()">Add New Item</button>
    </div>
    
    <!-- Items Table -->
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($response['data']['items'] as $item): ?>
            <tr>
                <td><?= htmlspecialchars($item['id']) ?></td>
                <td><?= htmlspecialchars($item['title']) ?></td>
                <td><?= htmlspecialchars($item['description']) ?></td>
                <td>
                    <button class="btn btn-sm btn-info" onclick="editItem(<?= $item['id'] ?>)">Edit</button>
                    <button class="btn btn-sm btn-danger" onclick="deleteItem(<?= $item['id'] ?>)">Delete</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</main>

<?php include 'footer.php'; ?>
```

### Step 3: Update Navigation

Edit `admin/header.php` and add to sidebar:

```php
<li class="nav-item">
    <a href="new_module.php" class="nav-link <?= $current_page == 'new_module' ? 'active' : '' ?>">
        <i class="nav-icon">📋</i>
        <span>Module Name</span>
    </a>
</li>
```

### Step 4: Create Database Table

Add to `database/cultural_platform.sql`:

```sql
CREATE TABLE tbl_new_module (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES tbl_users(user_id)
);
```

---

## Database Operations

### Using PDO Prepared Statements

**Safe way (prevents SQL injection):**

```php
// Prepare statement with placeholders
$stmt = $this->db->prepare("SELECT * FROM tbl_users WHERE email = ? AND status = ?");

// Execute with parameters
$stmt->execute([$email, $status]);

// Get results
$result = $stmt->fetch();           // Single row
$results = $stmt->fetchAll();       // All rows
```

**Unsafe way (NEVER DO THIS):**

```php
// VULNERABLE TO SQL INJECTION!
$query = "SELECT * FROM tbl_users WHERE email = '$email'";
$stmt = $this->db->prepare($query);
$stmt->execute();
```

### Query Examples

```php
// SELECT
$stmt = $this->db->prepare("SELECT * FROM tbl_users WHERE id = ?");
$stmt->execute([$id]);

// INSERT
$stmt = $this->db->prepare("
    INSERT INTO tbl_users (full_name, email, password)
    VALUES (?, ?, ?)
");
$stmt->execute([$name, $email, $hash]);

// UPDATE
$stmt = $this->db->prepare("
    UPDATE tbl_users SET status = ? WHERE id = ?
");
$stmt->execute([$status, $id]);

// DELETE
$stmt = $this->db->prepare("DELETE FROM tbl_users WHERE id = ?");
$stmt->execute([$id]);
```

---

## Authentication & Authorization

### Checking Authentication

```php
// Verify session is valid
Auth::verifySession();  // Returns true or redirects to login

// Check user role
if (Auth::isRole('Super Administrator')) {
    // User is super admin
}

// Require super admin
Auth::requireSuperAdmin();  // Redirects if not super admin

// Get current user
$userId = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'];
```

### Session Variables

```php
$_SESSION['user_id']          // User ID
$_SESSION['user_email']       // User email
$_SESSION['user_role']        // User role
$_SESSION['user_name']        // Full name
$_SESSION['login_time']       // Login timestamp
$_SESSION['last_activity']    // Last activity
```

---

## Frontend Development

### JavaScript Utilities (assets/js/app.js)

```javascript
// Alerts
showAlert('Success message', 'success');  // success, danger, warning, info
showLoading();
hideLoading();

// Forms
validateEmail(email);
validatePassword(password);
getPasswordStrength(password);
FormValidator.validate(formData, rules);

// Tables
DataTable.search(searchTerm);
DataTable.sort(column);
DataTable.paginate(pageNumber);
exportTableToCSV();

// Utilities
formatDate(date);
formatCurrency(amount);
capitalizeString(str);
debounce(function, delay);
```

### CSS Classes

```css
/* Buttons */
.btn .btn-primary .btn-success .btn-danger .btn-warning .btn-info

/* Cards */
.card .card-header .card-body .card-footer

/* Forms */
.form-group .form-control .form-check

/* Tables */
.table .table-striped .table-hover

/* Alerts */
.alert .alert-success .alert-danger .alert-warning .alert-info

/* Layout */
.container .row .col .grid
```

---

## Best Practices

### 1. Security

✅ **DO**:
- Use prepared statements for all database queries
- Sanitize all user inputs
- Escape all output
- Verify user roles before allowing actions
- Log administrative actions
- Use password hashing (bcrypt)

❌ **DON'T**:
- Build SQL queries with string concatenation
- Trust user input without validation
- Expose sensitive data in error messages
- Allow unauthorized access to admin functions
- Store passwords in plain text

### 2. Code Organization

✅ **DO**:
- Keep models in `/models/`
- Keep views in `/admin/`
- Use one model per class
- Follow naming conventions
- Comment complex logic
- Use meaningful variable names

❌ **DON'T**:
- Mix database code with UI code
- Create huge monolithic files
- Use cryptic variable names
- Leave commented-out code
- Duplicate code across files

### 3. Database

✅ **DO**:
- Use foreign keys for relationships
- Create indexes for frequently queried columns
- Normalize database schema
- Use transactions for complex operations
- Back up regularly

❌ **DON'T**:
- Store duplicate data
- Create overly complex queries
- Use SELECT * queries
- Skip data validation
- Ignore error handling

### 4. Error Handling

✅ **DO**:
```php
try {
    // Database operation
} catch (Exception $e) {
    return $this->response(false, 'Error message', null);
}
```

❌ **DON'T**:
```php
// No error handling
$stmt->execute();
```

---

## Common Tasks

### Task 1: Add a New Admin Page

1. Create model: `models/NewThing.php`
2. Create view: `admin/new_thing.php`
3. Update header.php navigation
4. Create database table
5. Test access and functionality

### Task 2: Add a Search Feature

```php
// In model
public function searchItems($query, $page = 1, $limit = 10) {
    $query = "
        SELECT * FROM tbl_items
        WHERE title LIKE ? OR description LIKE ?
        ORDER BY id DESC
    ";
    $searchTerm = '%' . $query . '%';
    // Use paginate() and execute()
}

// In view
<input type="text" id="searchBox" placeholder="Search...">
<script>
    document.getElementById('searchBox').addEventListener('keyup', function() {
        // Call search API
    });
</script>
```

### Task 3: Add Validation Rules

In `models/BaseModel.php`, add to validation rules:

```php
protected function validate($data, $rules) {
    $errors = [];
    foreach ($rules as $field => $fieldRules) {
        $ruleParts = explode('|', $fieldRules);
        foreach ($ruleParts as $rule) {
            // Check rule and add errors
        }
    }
    return ['valid' => empty($errors), 'errors' => $errors];
}
```

---

## Troubleshooting

### Issue: Database Connection Error

```
PDOException: could not find driver
```

**Solution**:
1. Check PHP is installed and running
2. Verify MySQL extension is enabled in php.ini
3. Check database credentials in config/database.php

### Issue: Undefined Variable

```
Notice: Undefined variable: $variable
```

**Solution**:
1. Check variable is initialized before use
2. Use isset() to check existence
3. Initialize default values

### Issue: SQL Syntax Error

```
SQLSTATE[HY000]: Syntax error in SQL statement
```

**Solution**:
1. Use MySQL CLI to test query
2. Check for SQL keyword typos
3. Verify table/column names exist

---

## Code Examples

### Example 1: Creating a Simple CRUD Model

```php
<?php
require_once __DIR__ . '/BaseModel.php';

class Product extends BaseModel {
    
    // CREATE
    public function create($data) {
        $stmt = $this->db->prepare("
            INSERT INTO tbl_products (name, price, description)
            VALUES (?, ?, ?)
        ");
        $result = $stmt->execute([
            $this->sanitize($data['name']),
            (float)$data['price'],
            $this->sanitize($data['description'])
        ]);
        return $this->response($result, 'Product created');
    }
    
    // READ
    public function getById($id) {
        $stmt = $this->db->prepare("
            SELECT * FROM tbl_products WHERE id = ?
        ");
        $stmt->execute([(int)$id]);
        return $stmt->fetch();
    }
    
    // UPDATE
    public function update($id, $data) {
        $stmt = $this->db->prepare("
            UPDATE tbl_products
            SET name = ?, price = ?, description = ?
            WHERE id = ?
        ");
        $result = $stmt->execute([
            $this->sanitize($data['name']),
            (float)$data['price'],
            $this->sanitize($data['description']),
            (int)$id
        ]);
        return $this->response($result, 'Product updated');
    }
    
    // DELETE
    public function delete($id) {
        $stmt = $this->db->prepare("
            DELETE FROM tbl_products WHERE id = ?
        ");
        $result = $stmt->execute([(int)$id]);
        return $this->response($result, 'Product deleted');
    }
}
```

### Example 2: Creating an Admin Page

```php
<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/Product.php';

// Verify auth
Auth::verifySession();
Auth::requireSuperAdmin();

// Get data
$page = $_GET['page'] ?? 1;
$product = new Product();
$products = $product->getAll($page);

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'create') {
        $product->create($_POST);
    } elseif ($_POST['action'] === 'update') {
        $product->update($_POST['id'], $_POST);
    } elseif ($_POST['action'] === 'delete') {
        $product->delete($_POST['id']);
    }
}

include 'header.php';
?>

<main class="main-content">
    <!-- Your HTML here -->
</main>

<?php include 'footer.php'; ?>
```

### Example 3: Form Validation

```php
// In your AJAX endpoint
$data = $_POST;

$rules = [
    'email' => 'required|email',
    'password' => 'required|min:8',
    'name' => 'required|min:3|max:100'
];

$validation = (new BaseModel())->validate($data, $rules);

if (!$validation['valid']) {
    echo json_encode(['success' => false, 'errors' => $validation['errors']]);
    exit;
}

// Process valid data
```

---

## Development Workflow

### 1. Plan
- Define requirements
- Design database schema
- Plan UI/UX

### 2. Database
- Create tables
- Set up relationships
- Create indexes

### 3. Backend
- Create model class
- Implement CRUD methods
- Add validation

### 4. Frontend
- Create admin page
- Build HTML form
- Add JavaScript interaction

### 5. Test
- Test CRUD operations
- Test validation
- Test error handling
- Test security

### 6. Document
- Add code comments
- Update README
- Create user guide

---

## Resources

### Internal Documentation
- README.md - Full project documentation
- SETUP.md - Setup guide
- PROJECT_SUMMARY.md - Project overview

### External Resources
- [PHP Manual](https://www.php.net/)
- [PDO Documentation](https://www.php.net/manual/en/book.pdo.php)
- [MySQL 8.0](https://dev.mysql.com/doc/refman/8.0/en/)
- [Bootstrap 5](https://getbootstrap.com/docs/5.0/)

---

## Questions?

Refer to:
1. Code comments in source files
2. This developer guide
3. README.md for project overview
4. SETUP.md for setup issues

---

**Last Updated**: 2024
**Version**: 1.0.0

*Happy coding! 🎨*
