# Instructor Guide: Web Application Security & Secure Coding Exercises

This guide details the security training exercises designed for the **Employee Hub Web Application**. Each module maps directly to the OWASP Top 10 web application security risks.

---

## Exercise 1: SQL Injection (SQLi) Defense

### Objective
Understand how unescaped user inputs in SQL queries lead to authentication bypass or unauthorized data disclosure, and verify remediation using PDO prepared statements.

### Scenario
An attacker targets search inputs or authentication forms to execute arbitrary SQL commands.

### Insecure Implementation (Example for Analysis)
```php
// INSECURE: Direct concatenation allows SQL injection
$query = "SELECT * FROM users WHERE employee_code = '" . $_POST['code'] . "' AND password = '" . $_POST['pass'] . "'";
$result = mysqli_query($conn, $query);
```

### Remediation Applied in Employee Hub
```php
// SECURE: PDO Prepared Statements with Parameter Binding
$stmt = $db->prepare("
    SELECT u.*, r.name as role_name 
    FROM users u 
    JOIN roles r ON u.role_id = r.id 
    WHERE u.employee_code = :input AND u.is_active = 1 
    LIMIT 1
");
$stmt->execute([':input' => $login_input]);
```

### OWASP Reference
- **A03:2021 – Injection**

---

## Exercise 2: Cross-Site Scripting (XSS) Prevention

### Objective
Identify context-aware output encoding techniques to prevent malicious script injection in user-supplied profile fields, announcements, or directory cards.

### Scenario
An attacker inputs `<script>alert(document.cookie)</script>` into profile fields or document comments.

### Insecure Implementation
```php
<!-- INSECURE: Direct output rendering -->
<div>Welcome, <?= $_GET['name'] ?></div>
```

### Remediation Applied in Employee Hub
```php
// SECURE: Context-aware HTML entity escaping helper
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}
```
Usage in template:
```html
<div>Welcome, <?= e($employee['first_name']) ?></div>
```

### OWASP Reference
- **A03:2021 – Injection / Cross-Site Scripting (XSS)**

---

## Exercise 3: Insecure Direct Object References (IDOR) & Broken Access Control

### Objective
Learn how authorization checks prevent users from accessing or modifying other employees' private records or documents by simply tampering with URL parameter IDs (`?id=2`).

### Scenario
An employee changes `profile.php?id=2` to `profile.php?id=1` to attempt unauthorized profile viewing or administrative document access.

### Remediation Applied
- Server-side role validation (`require_admin()`).
- Data access constraints checking ownership (`uploaded_by = :user_id`).

### OWASP Reference
- **A01:2021 – Broken Access Control**

---

## Exercise 4: Cross-Site Request Forgery (CSRF) Protection

### Objective
Implement anti-CSRF tokens for non-idempotent HTTP POST operations (e.g., changing passwords, uploading documents, creating employee accounts).

### Remediation Applied
```php
// CSRF Token Generation & Validation
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf_token($token) {
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}
```

### OWASP Reference
- **A01:2021 – Broken Access Control (CSRF)**

---

## Exercise 5: Secure File Upload Validation

### Objective
Prevent arbitrary file execution (e.g. webshell upload `.php`) through strict file extension checks, MIME type verification, random filename generation, and storing files outside public root.

### Remediation Applied
1. Validate MIME type via `finfo_file()`.
2. Generate randomized non-predictable filename `doc_RANDOMHASH.pdf`.
3. Enforce file size limit (`MAX_UPLOAD_SIZE`).

### OWASP Reference
- **A04:2021 – Insecure Design / Unrestricted Upload**
