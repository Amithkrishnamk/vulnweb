# Installation Guide: Employee Hub Security Training Platform

> [!CAUTION]
> **Isolated Environment Warning**: This application is strictly intended for educational training in an isolated laboratory environment. Do NOT deploy on public networks.

---

## Option A: Quick Run via PHP Built-in Server & MySQL (XAMPP / Native)

### Requirements
- PHP 8.0+
- MySQL / MariaDB

### Setup Steps
1. **Import Database Schema**:
   Import `database/schema.sql` into your MySQL instance using phpMyAdmin or the mysql CLI:
   ```bash
   mysql -u root -p < database/schema.sql
   ```

2. **Configure Connection**:
   Update `config/database.php` or set environment variables:
   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'employee_hub');
   ```

3. **Start Built-in Server**:
   From the project directory root, launch the development server:
   ```bash
   php -S 127.0.0.1:8000
   ```

4. **Access the Portal**:
   Open your browser to `http://127.0.0.1:8000`

---

## Option B: Run via Docker Compose

### Setup Steps
1. **Launch Containers**:
   ```bash
   docker-compose up -d
   ```
2. **Access the Application**:
   Open your browser to `http://localhost:8080`

---

## Default Training Credentials

| Role | Employee ID | Email | Default Password |
| :--- | :--- | :--- | :--- |
| **Administrator** | `EMP001` | `admin@corp.local` | `Password123!` |
| **HR Manager** | `EMP002` | `jane.doe@corp.local` | `Password123!` |
| **Security Analyst**| `EMP003` | `john.lee@corp.local` | `Password123!` |
