# Student Lab Manual: Employee Hub Secure Coding & Code Auditing Exercises

Welcome to the **Employee Hub Security Training Laboratory**. This manual contains hands-on code auditing, risk assessment, and secure development exercises.

---

## Lab Exercise 1: Authentication & Password Storage Security

### Task
1. Inspect `index.php` and `change_password.php`.
2. Locate how user passwords are verified during login and updated during password changes.

### Lab Questions
- Why is `password_verify()` combined with `password_hash($pass, PASSWORD_BCRYPT)` preferred over legacy MD5 or SHA1 hashing?
- How does `session_regenerate_id(true)` protect against session fixation attacks during successful login?

---

## Lab Exercise 2: Code Audit for SQL Injection Vulnerabilities

### Task
1. Audit `directory.php` search queries.
2. Verify how user inputs (`$_GET['search']` and `$_GET['department_id']`) are processed before execution against the MySQL database.

### Audit Checklist
- [ ] Are query parameters directly concatenated into SQL strings?
- [ ] Are parameter placeholders (`:s`, `:dept`) utilized with PDO `execute()`?
- [ ] What is the impact if input sanitization or parameter binding is removed?

---

## Lab Exercise 3: Cross-Site Scripting (XSS) Code Defense

### Task
1. Inspect `profile.php` and `dashboard.php`.
2. Trace the flow of user-supplied data from database record to HTML output.

### Lab Exercise
- Identify where the helper function `e()` is used.
- Explain why HTML escaping is necessary even when reading data stored in a trusted database.

---

## Lab Exercise 4: File Upload Security Controls

### Task
1. Open `documents.php` and locate the POST request handler for file uploads.
2. Identify the three distinct validation checks applied to incoming files.

### Validation Checklist
1. **Size check**: How is file size capped?
2. **MIME type check**: Why is `finfo_file()` used instead of relying solely on `$_FILES['file']['type']`?
3. **Filename sanitization**: How does renaming the file on disk prevent webshell execution attacks?

---

## Lab Exercise 5: Authorization & Role Access Controls

### Task
1. Attempt to access `admin/index.php` while logged in as a standard employee account (`EMP002`).
2. Observe the application's response and inspect `includes/auth.php` (`require_admin()` function).

### Lab Questions
- How does the server enforce authorization before rendering administrative interfaces?
- What security risks arise if authorization is enforced using client-side JavaScript or CSS hidden elements instead of server-side checks?
