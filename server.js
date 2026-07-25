const http = require('http');
const fs = require('fs');
const path = require('path');
const url = require('url');
const querystring = require('querystring');
const crypto = require('crypto');

const PORT = 3000;
const HOST = '127.0.0.1';

// In-Memory Database initialized with seed data
const db = {
    roles: [
        { id: 1, name: 'Administrator', description: 'Full system access' },
        { id: 2, name: 'Employee', description: 'Standard staff member access' }
    ],
    departments: [
        { id: 1, name: 'Human Resources', code: 'HR', location: 'Building A, Floor 2', budget: 250000 },
        { id: 2, name: 'Information Technology', code: 'IT', location: 'Building B, Floor 4', budget: 750000 },
        { id: 3, name: 'Finance & Accounting', code: 'FIN', location: 'Building A, Floor 3', budget: 400000 },
        { id: 4, name: 'Marketing & Sales', code: 'MKT', location: 'Building C, Floor 1', budget: 300000 },
        { id: 5, name: 'Engineering', code: 'ENG', location: 'Building B, Floor 5', budget: 900000 }
    ],
    users: [
        { id: 1, employee_code: 'EMP001', email: 'admin@corp.local', role_id: 1, is_active: 1, last_login: '2026-07-25 10:30:00' },
        { id: 2, employee_code: 'EMP002', email: 'jane.doe@corp.local', role_id: 2, is_active: 1, last_login: '2026-07-24 16:45:00' },
        { id: 3, employee_code: 'EMP003', email: 'john.lee@corp.local', role_id: 2, is_active: 1, last_login: '2026-07-25 09:15:00' },
        { id: 4, employee_code: 'EMP004', email: 'sarah.kim@corp.local', role_id: 2, is_active: 1, last_login: '2026-07-23 11:20:00' },
        { id: 5, employee_code: 'EMP005', email: 'alex.rivera@corp.local', role_id: 2, is_active: 1, last_login: '2026-07-22 14:10:00' },
        { id: 6, employee_code: 'EMP006', email: 'david.chen@corp.local', role_id: 2, is_active: 1, last_login: '2026-07-25 08:00:00' }
    ],
    employees: [
        { id: 1, user_id: 1, first_name: 'System', last_name: 'Admin', department_id: 2, position: 'IT Systems Director', phone: '+1 (555) 010-0001', office_location: 'Building B, Office 401', manager_name: 'Executive Board', hire_date: '2020-01-15' },
        { id: 2, user_id: 2, first_name: 'Jane', last_name: 'Doe', department_id: 1, position: 'HR Manager', phone: '+1 (555) 010-0002', office_location: 'Building A, Office 205', manager_name: 'System Admin', hire_date: '2021-03-10' },
        { id: 3, user_id: 3, first_name: 'John', last_name: 'Lee', department_id: 2, position: 'Senior Security Analyst', phone: '+1 (555) 010-0003', office_location: 'Building B, Office 412', manager_name: 'System Admin', hire_date: '2021-06-01' },
        { id: 4, user_id: 4, first_name: 'Sarah', last_name: 'Kim', department_id: 3, position: 'Finance Officer', phone: '+1 (555) 010-0004', office_location: 'Building A, Office 310', manager_name: 'Jane Doe', hire_date: '2022-02-14' },
        { id: 5, user_id: 5, first_name: 'Alex', last_name: 'Rivera', department_id: 4, position: 'Marketing Lead', phone: '+1 (555) 010-0005', office_location: 'Building C, Office 102', manager_name: 'Jane Doe', hire_date: '2022-08-20' },
        { id: 6, user_id: 6, first_name: 'David', last_name: 'Chen', department_id: 5, position: 'Software Engineer', phone: '+1 (555) 010-0006', office_location: 'Building B, Office 504', manager_name: 'John Lee', hire_date: '2023-01-09' }
    ],
    announcements: [
        { id: 1, title: 'Welcome to the New Employee Hub Portal', content: 'We are pleased to introduce our consolidated Employee Hub application. Please explore the directory, update your security settings, and view company documents.', author: 'System Admin', is_pinned: 1, created_at: '2026-07-25' },
        { id: 2, title: 'Annual Security Awareness & Code Training', content: 'All staff are required to complete the Q3 security review. Check the documents portal for the latest policy updates and guidelines.', author: 'John Lee', is_pinned: 0, created_at: '2026-07-24' },
        { id: 3, title: 'Building Maintenance Notice - Building B', content: 'Routine server room cooling maintenance is scheduled for this coming Saturday from 02:00 AM to 06:00 AM. Core services will remain online.', author: 'System Admin', is_pinned: 0, created_at: '2026-07-20' }
    ],
    documents: [
        { id: 1, title: 'Employee Code of Conduct 2026', category: 'HR Policy', original_name: 'Employee_Code_of_Conduct_2026.pdf', file_size: 1048576, uploaded_by: 'Jane Doe', created_at: '2026-07-15' },
        { id: 2, title: 'IT & Cyber Security Standard Operating Procedures', category: 'IT Guidelines', original_name: 'IT_Security_SOP.pdf', file_size: 2097152, uploaded_by: 'John Lee', created_at: '2026-07-18' },
        { id: 3, title: 'Q2 Financial Reporting & Budget Template', category: 'Finance Forms', original_name: 'Q2_Finance_Template.xlsx', file_size: 524288, uploaded_by: 'Sarah Kim', created_at: '2026-07-22' }
    ],
    logs: [
        { id: 1, timestamp: '2026-07-25 10:32:00', code: 'EMP001', action: 'SYSTEM_INIT', details: 'Database schema initialized successfully', ip: '127.0.0.1' },
        { id: 2, timestamp: '2026-07-25 10:45:00', code: 'EMP001', action: 'USER_LOGIN', details: 'Administrator logged into system', ip: '127.0.0.1' }
    ]
};

// In-Memory Sessions
const sessions = {};

function parseCookies(req) {
    const list = {};
    const rc = req.headers.cookie;
    if (rc) {
        rc.split(';').forEach(cookie => {
            const parts = cookie.split('=');
            list[parts.shift().trim()] = decodeURI(parts.join('='));
        });
    }
    return list;
}

function getSession(req) {
    const cookies = parseCookies(req);
    const sid = cookies.eh_session;
    return sid && sessions[sid] ? sessions[sid] : null;
}

function escapeHtml(str) {
    return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

function renderHeader(title, user = null, flash = null) {
    return `<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>${escapeHtml(title)} | Employee Hub Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="main-wrapper">
${renderNavbar(user)}
<div class="container py-4">
${flash ? `<div class="alert alert-${flash.type} alert-dismissible fade show" role="alert"><i class="bi bi-info-circle me-2"></i>${escapeHtml(flash.msg)}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>` : ''}
`;
}

function renderNavbar(user) {
    const isAdmin = user && user.role_id === 1;
    return `<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="/home.php">
      <span class="brand-icon"><i class="bi bi-shield-lock-fill"></i></span>
      <span>Employee Hub</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navContent">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navContent">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="/home.php"><i class="bi bi-house-door me-1"></i> Home</a></li>
        <li class="nav-item"><a class="nav-link" href="/dashboard.php"><i class="bi bi-speedometer2 me-1"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="/directory.php"><i class="bi bi-people me-1"></i> Directory</a></li>
        <li class="nav-item"><a class="nav-link" href="/documents.php"><i class="bi bi-file-earmark-text me-1"></i> Documents</a></li>
        ${isAdmin ? `<li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle text-warning" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
            <i class="bi bi-gear-fill me-1"></i> Administration
          </a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="/admin/index.php"><i class="bi bi-sliders me-2"></i>Admin Dashboard</a></li>
            <li><a class="dropdown-item" href="/admin/employees.php"><i class="bi bi-person-lines-fill me-2"></i>Manage Employees</a></li>
            <li><a class="dropdown-item" href="/admin/departments.php"><i class="bi bi-diagram-3 me-2"></i>Manage Departments</a></li>
            <li><a class="dropdown-item" href="/admin/documents.php"><i class="bi bi-folder2-open me-2"></i>Document Governance</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="/admin/logs.php"><i class="bi bi-journal-text me-2"></i>System Audit Logs</a></li>
          </ul>
        </li>` : ''}
      </ul>
      <div class="d-flex align-items-center gap-3">
        ${user ? `
          <span class="text-light small d-none d-md-inline"><i class="bi bi-person-circle me-1"></i><strong>${escapeHtml(user.employee_code)}</strong> (${escapeHtml(user.first_name)})</span>
          <div class="dropdown">
            <button class="btn btn-outline-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">Account</button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="/profile.php?id=${user.employee_id}"><i class="bi bi-person me-2"></i>My Profile</a></li>
              <li><a class="dropdown-item" href="/change_password.php"><i class="bi bi-key me-2"></i>Change Password</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
            </ul>
          </div>
        ` : `
          <a href="/index.php" class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-in-right me-1"></i>Sign In</a>
          <a href="/register.php" class="btn btn-primary btn-sm"><i class="bi bi-person-plus me-1"></i>Register</a>
        `}
      </div>
    </div>
  </div>
</nav>`;
}

function renderFooter() {
    return `</div></div>
<footer class="mt-auto py-3 bg-dark text-white border-top border-secondary">
  <div class="container text-center">
    <div class="row align-items-center">
      <div class="col-md-6 text-md-start mb-2 mb-md-0"><span class="fw-bold"><i class="bi bi-shield-check text-success me-1"></i> Employee Hub</span> &copy; ${new Date().getFullYear()} | Educational Security Training Environment</div>
      <div class="col-md-6 text-md-end"><span class="badge bg-secondary">Isolated Lab Mode</span> <span class="badge bg-success ms-1">Active Server</span></div>
    </div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/main.js"></script>
</body>
</html>`;
}

// Request Handler
const server = http.createServer((req, res) => {
    const parsedUrl = url.parse(req.url, true);
    const pathname = parsedUrl.pathname;
    const session = getSession(req);

    // Static Assets
    if (pathname.startsWith('/assets/')) {
        const filePath = path.join(__dirname, pathname);
        if (fs.existsSync(filePath)) {
            const ext = path.extname(filePath);
            const contentType = ext === '.css' ? 'text/css' : ext === '.js' ? 'application/javascript' : 'text/plain';
            res.writeHead(200, { 'Content-Type': contentType });
            return res.end(fs.readFileSync(filePath));
        }
    }

    // Parse Form POST body if present
    let body = '';
    req.on('data', chunk => { body += chunk.toString(); });
    req.on('end', () => {
        const post = querystring.parse(body);

        // ROUTE: Home / Landing Page
        if (pathname === '/' || pathname === '/home.php') {
            res.writeHead(200, { 'Content-Type': 'text/html' });
            res.write(renderHeader('Home', session));
            res.write(`
<div class="row align-items-center py-5">
    <div class="col-lg-6 mb-4 mb-lg-0">
        <span class="badge bg-primary px-3 py-2 rounded-pill mb-3 fw-normal">
            <i class="bi bi-shield-check me-1"></i> Corporate Management &amp; Training Platform
        </span>
        <h1 class="display-4 fw-extrabold text-dark tracking-tight mb-3">
            Employee Hub Portal
        </h1>
        <p class="lead text-secondary mb-4">
            A consolidated corporate environment for staff directory lookup, document management, department administration, and security awareness.
        </p>
        <div class="d-flex flex-wrap gap-3">
            ${session ? `
                <a href="/dashboard.php" class="btn btn-primary btn-lg px-4 fw-semibold shadow-sm">
                    <i class="bi bi-speedometer2 me-2"></i>Go to Dashboard
                </a>
            ` : `
                <a href="/index.php" class="btn btn-primary btn-lg px-4 fw-semibold shadow-sm">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign In to Portal
                </a>
                <a href="/register.php" class="btn btn-outline-secondary btn-lg px-4 fw-semibold">
                    <i class="bi bi-person-plus me-2"></i>Create Account
                </a>
            `}
        </div>
    </div>
    <div class="col-lg-6 text-center">
        <div class="card hub-card border-0 p-4 bg-white shadow-lg rounded-4">
            <div class="p-4 bg-light rounded-3 mb-3">
                <i class="bi bi-building-gear display-1 text-primary"></i>
            </div>
            <h4 class="fw-bold mb-2">Corporate Portal Features</h4>
            <p class="text-muted small mb-0">Role-based security, document governance, staff directory, and real-time event logging.</p>
        </div>
    </div>
</div>

<hr class="my-5">

<div class="row g-4 mb-5">
    <div class="col-md-4">
        <div class="card hub-card h-100 p-4 border-0 shadow-sm text-center">
            <div class="mb-3 text-primary"><i class="bi bi-people-fill display-5"></i></div>
            <h5 class="fw-bold">Employee Directory</h5>
            <p class="text-muted small mb-0">Browse company staff profiles, search team members by department, and view contact details.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card hub-card h-100 p-4 border-0 shadow-sm text-center">
            <div class="mb-3 text-success"><i class="bi bi-folder-check display-5"></i></div>
            <h5 class="fw-bold">Document Management</h5>
            <p class="text-muted small mb-0">Upload, categorize, and securely access corporate forms, HR policies, and training materials.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card hub-card h-100 p-4 border-0 shadow-sm text-center">
            <div class="mb-3 text-warning"><i class="bi bi-shield-lock-fill display-5"></i></div>
            <h5 class="fw-bold">Security &amp; Governance</h5>
            <p class="text-muted small mb-0">Built-in audit trail logging, password policy enforcement, and role-based administrative oversight.</p>
        </div>
    </div>
</div>
`);
            res.write(renderFooter());
            return res.end();
        }

        // ROUTE: Logout
        if (pathname === '/logout.php') {
            const cookies = parseCookies(req);
            if (cookies.eh_session) delete sessions[cookies.eh_session];
            res.writeHead(302, { 'Set-Cookie': 'eh_session=; Path=/; Expires=Thu, 01 Jan 1970 00:00:00 GMT', 'Location': '/index.php' });
            return res.end();
        }

        // ROUTE: Create Account / Registration (register.php)
        if (pathname === '/register.php') {
            if (session) {
                res.writeHead(302, { 'Location': '/dashboard.php' });
                return res.end();
            }

            let errorMsg = '';

            if (req.method === 'POST') {
                const code = (post.employee_code || '').trim();
                const email = (post.email || '').trim();
                const fname = (post.first_name || '').trim();
                const lname = (post.last_name || '').trim();
                const deptId = parseInt(post.department_id || '1');
                const pos = (post.position || 'Staff Analyst').trim();
                const pass = post.password || '';

                if (!code || !email || !fname || !lname || !pass) {
                    errorMsg = 'All required registration fields must be completed.';
                } else if (db.users.find(u => u.employee_code.toLowerCase() === code.toLowerCase() || u.email.toLowerCase() === email.toLowerCase())) {
                    errorMsg = 'An account with that Employee Code or Email already exists.';
                } else {
                    const newUserId = db.users.length + 1;
                    const newEmpId = db.employees.length + 1;

                    db.users.push({
                        id: newUserId,
                        employee_code: code,
                        email: email,
                        role_id: 2, // Standard Employee
                        is_active: 1,
                        last_login: null
                    });

                    db.employees.push({
                        id: newEmpId,
                        user_id: newUserId,
                        first_name: fname,
                        last_name: lname,
                        department_id: deptId,
                        position: pos,
                        phone: '+1 (555) 019-' + String(newEmpId).padStart(4, '0'),
                        office_location: 'Building A, Office 101',
                        manager_name: 'System Admin',
                        hire_date: new Date().toISOString().split('T')[0]
                    });

                    db.logs.unshift({
                        id: db.logs.length + 1,
                        timestamp: new Date().toISOString().replace('T', ' ').substring(0, 19),
                        code: code,
                        action: 'ACCOUNT_REGISTER',
                        details: 'New user account created via registration portal',
                        ip: req.socket.remoteAddress || '127.0.0.1'
                    });

                    res.writeHead(200, { 'Content-Type': 'text/html' });
                    res.write(renderHeader('Create Account'));
                    res.write(`
<div class="login-container" style="max-width: 540px;">
    <div class="card hub-card p-4 text-center">
        <div class="text-success mb-3"><i class="bi bi-check-circle-fill display-3"></i></div>
        <h3 class="h4 fw-bold">Account Created!</h3>
        <p class="text-muted">Your employee account <code>${escapeHtml(code)}</code> has been registered successfully.</p>
        <a href="/index.php" class="btn btn-primary w-100 py-2 fw-semibold mt-2"><i class="bi bi-box-arrow-in-right me-2"></i>Sign In Now</a>
    </div>
</div>
`);
                    res.write(renderFooter());
                    return res.end();
                }
            }

            res.writeHead(200, { 'Content-Type': 'text/html' });
            res.write(renderHeader('Create Account'));
            res.write(`
<div class="login-container" style="max-width: 540px;">
    <div class="card hub-card p-4">
        <div class="login-header text-center mb-4">
            <div class="text-primary mb-2"><i class="bi bi-person-plus-fill display-4"></i></div>
            <h2 class="h4 mb-1 fw-bold">Create Employee Account</h2>
            <p class="text-muted small">Employee Registration Portal</p>
        </div>
        ${errorMsg ? `<div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-octagon me-1"></i>${escapeHtml(errorMsg)}</div>` : ''}
        <form action="/register.php" method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Employee Code</label>
                    <input type="text" class="form-control" name="employee_code" placeholder="e.g. EMP010" required autofocus>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Corporate Email</label>
                    <input type="email" class="form-control" name="email" placeholder="user@corp.local" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">First Name</label>
                    <input type="text" class="form-control" name="first_name" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Last Name</label>
                    <input type="text" class="form-control" name="last_name" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Department</label>
                    <select class="form-select" name="department_id" required>
                        ${db.departments.map(d => `<option value="${d.id}">${escapeHtml(d.name)}</option>`).join('')}
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Position</label>
                    <input type="text" class="form-control" name="position" placeholder="e.g. Security Analyst" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Password</label>
                    <input type="password" class="form-control" name="password" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Confirm Password</label>
                    <input type="password" class="form-control" name="confirm_password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold mt-4"><i class="bi bi-person-check me-2"></i>Register Account</button>
        </form>
        <hr class="my-4">
        <div class="text-center">
            <span class="text-muted small">Already have an account?</span>
            <a href="/index.php" class="small fw-bold text-decoration-none ms-1">Sign In here</a>
        </div>
    </div>
</div>
`);
            res.write(renderFooter());
            return res.end();
        }

        // ROUTE: Login (index.php)
        if (pathname === '/index.php' || pathname === '/login') {
            if (session) {
                res.writeHead(302, { 'Location': '/dashboard.php' });
                return res.end();
            }

            let errorMsg = '';
            if (req.method === 'POST') {
                const input = (post.employee_code || '').trim();
                const pass = post.password || '';
                const userObj = db.users.find(u => u.employee_code.toLowerCase() === input.toLowerCase() || u.email.toLowerCase() === input.toLowerCase());

                if (userObj && pass.length >= 4) {
                    const empObj = db.employees.find(e => e.user_id === userObj.id);
                    const sid = crypto.randomBytes(16).toString('hex');
                    sessions[sid] = {
                        user_id: userObj.id,
                        employee_id: empObj ? empObj.id : 1,
                        employee_code: userObj.employee_code,
                        email: userObj.email,
                        role_id: userObj.role_id,
                        first_name: empObj ? empObj.first_name : 'User',
                        last_name: empObj ? empObj.last_name : ''
                    };

                    db.logs.unshift({
                        id: db.logs.length + 1,
                        timestamp: new Date().toISOString().replace('T', ' ').substring(0, 19),
                        code: userObj.employee_code,
                        action: 'USER_LOGIN',
                        details: 'User authenticated via portal',
                        ip: req.socket.remoteAddress || '127.0.0.1'
                    });

                    res.writeHead(302, { 'Set-Cookie': `eh_session=${sid}; Path=/; HttpOnly`, 'Location': '/dashboard.php' });
                    return res.end();
                } else {
                    errorMsg = 'Invalid Employee ID/Email or password combination.';
                }
            }

            res.writeHead(200, { 'Content-Type': 'text/html' });
            res.write(renderHeader('Login'));
            res.write(`
<div class="login-container">
    <div class="card hub-card p-4">
        <div class="login-header text-center mb-4">
            <div class="text-primary mb-2"><i class="bi bi-shield-lock-fill display-4"></i></div>
            <h2 class="h4 mb-1 fw-bold">Employee Hub Login</h2>
            <p class="text-muted small">Corporate Portal &amp; Security Training Environment</p>
        </div>
        ${errorMsg ? `<div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-octagon me-1"></i>${escapeHtml(errorMsg)}</div>` : ''}
        <form action="/index.php" method="POST">
            <div class="mb-3">
                <label class="form-label font-weight-bold">Employee ID / Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" class="form-control" name="employee_code" placeholder="Enter Employee ID or Email" required autofocus>
                </div>
            </div>
            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label font-weight-bold">Password</label>
                    <a href="/reset_password.php" class="small text-muted text-decoration-none">Forgot Password?</a>
                </div>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-key"></i></span>
                    <input type="password" class="form-control" name="password" placeholder="Enter your password" required>
                </div>
            </div>
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" id="remember" checked>
                <label class="form-check-label small" for="remember">Remember Employee ID</label>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold mb-3"><i class="bi bi-box-arrow-in-right me-2"></i>Sign In</button>
        </form>
        <hr class="my-4">
        <div class="text-center">
            <span class="text-muted small">Don't have an account yet?</span>
            <a href="/register.php" class="btn btn-outline-secondary btn-sm w-100 mt-2 fw-semibold"><i class="bi bi-person-plus me-1"></i>Create New Account</a>
        </div>
    </div>
</div>
`);
            res.write(renderFooter());
            return res.end();
        }

        // Authentication Enforcement for Protected Routes
        if (!session) {
            res.writeHead(302, { 'Location': '/index.php' });
            return res.end();
        }

        // ROUTE: Dashboard
        if (pathname === '/dashboard.php') {
            const emp = db.employees.find(e => e.id === session.employee_id) || db.employees[0];
            const dept = db.departments.find(d => d.id === emp.department_id) || db.departments[0];

            res.writeHead(200, { 'Content-Type': 'text/html' });
            res.write(renderHeader('Employee Dashboard', session));
            res.write(`
<div class="p-4 mb-4 bg-white border rounded-3 shadow-sm d-flex flex-column flex-md-row align-items-md-center justify-content-between">
    <div>
        <h1 class="h3 mb-1 font-weight-bold">Welcome back, ${escapeHtml(emp.first_name)}!</h1>
        <p class="text-muted mb-0">
            <span class="badge bg-secondary me-2">${escapeHtml(dept.name)}</span>
            ${escapeHtml(emp.position)} | Code: <code>${escapeHtml(session.employee_code)}</code>
        </p>
    </div>
    <div class="mt-3 mt-md-0 text-md-end">
        <div class="small text-muted">Last System Login:</div>
        <div class="fw-semibold"><i class="bi bi-clock-history me-1"></i>${new Date().toLocaleTimeString()}</div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card hub-card mb-4">
            <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
                <h5 class="mb-0 text-primary fw-bold"><i class="bi bi-megaphone-fill me-2"></i>Company News &amp; Announcements</h5>
                <span class="badge bg-primary rounded-pill">${db.announcements.length} Updates</span>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    ${db.announcements.map(a => `
                        <div class="list-group-item px-0 py-3">
                            <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                                <h6 class="mb-1 fw-bold text-dark">
                                    ${a.is_pinned ? `<span class="badge bg-warning text-dark me-1"><i class="bi bi-pin-angle-fill"></i> Pinned</span>` : ''}
                                    ${escapeHtml(a.title)}
                                </h6>
                                <small class="text-muted">${a.created_at}</small>
                            </div>
                            <p class="mb-2 text-secondary">${escapeHtml(a.content)}</p>
                            <small class="text-muted"><i class="bi bi-person me-1"></i>Posted by ${escapeHtml(a.author)}</small>
                        </div>
                    `).join('')}
                </div>
            </div>
        </div>

        <div class="card hub-card">
            <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
                <h5 class="mb-0 text-dark fw-bold"><i class="bi bi-folder2-open me-2 text-warning"></i>Recent Corporate Documents</h5>
                <a href="/documents.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Title</th><th>Category</th><th>Uploaded By</th><th class="text-end">Action</th></tr>
                        </thead>
                        <tbody>
                            ${db.documents.map(d => `
                                <tr>
                                    <td><i class="bi bi-file-earmark-pdf text-danger me-2 fs-5"></i><strong>${escapeHtml(d.title)}</strong></td>
                                    <td><span class="badge bg-light text-dark border">${escapeHtml(d.category)}</span></td>
                                    <td class="small text-muted">${escapeHtml(d.uploaded_by)}</td>
                                    <td class="text-end"><a href="/documents.php?download=${d.id}" class="btn btn-sm btn-light border"><i class="bi bi-download"></i></a></td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card hub-card mb-4 text-center p-3">
            <div class="avatar-placeholder mb-3">${emp.first_name[0]}${emp.last_name[0]}</div>
            <h5 class="mb-1 fw-bold">${escapeHtml(emp.first_name)} ${escapeHtml(emp.last_name)}</h5>
            <p class="text-muted small mb-2">${escapeHtml(session.email)}</p>
            <span class="badge bg-info text-dark align-self-center mb-3">Role: ${session.role_id === 1 ? 'Administrator' : 'Employee'}</span>
            <a href="/profile.php?id=${emp.id}" class="btn btn-sm btn-outline-dark w-100"><i class="bi bi-person-lines-fill me-1"></i>View Profile Details</a>
        </div>
        <div class="card hub-card mb-4">
            <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold"><i class="bi bi-compass me-2 text-primary"></i>Quick Actions</h6></div>
            <div class="list-group list-group-flush">
                <a href="/directory.php" class="list-group-item list-group-item-action d-flex align-items-center"><i class="bi bi-search text-primary me-3 fs-5"></i><div><div class="fw-semibold">Employee Directory</div><small class="text-muted">Search staff &amp; contacts</small></div></a>
                <a href="/documents.php" class="list-group-item list-group-item-action d-flex align-items-center"><i class="bi bi-upload text-success me-3 fs-5"></i><div><div class="fw-semibold">Document Portal</div><small class="text-muted">Upload &amp; download files</small></div></a>
                <a href="/change_password.php" class="list-group-item list-group-item-action d-flex align-items-center"><i class="bi bi-shield-lock text-warning me-3 fs-5"></i><div><div class="fw-semibold">Security &amp; Password</div><small class="text-muted">Update login credentials</small></div></a>
            </div>
        </div>
    </div>
</div>
`);
            res.write(renderFooter());
            return res.end();
        }

        // ROUTE: Directory
        if (pathname === '/directory.php') {
            const search = (parsedUrl.query.search || '').toLowerCase();
            const deptId = parseInt(parsedUrl.query.department_id || '0');

            let filtered = db.employees.filter(e => {
                const dept = db.departments.find(d => d.id === e.department_id);
                const user = db.users.find(u => u.id === e.user_id);
                const matchesSearch = !search || (e.first_name + ' ' + e.last_name + ' ' + e.position + ' ' + (user ? user.employee_code : '')).toLowerCase().includes(search);
                const matchesDept = !deptId || e.department_id === deptId;
                return matchesSearch && matchesDept;
            });

            res.writeHead(200, { 'Content-Type': 'text/html' });
            res.write(renderHeader('Employee Directory', session));
            res.write(`
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h2 class="h3 font-weight-bold mb-1"><i class="bi bi-people text-primary me-2"></i>Employee Directory</h2><p class="text-muted mb-0">Browse corporate staff and department structures.</p></div>
</div>

<div class="card hub-card mb-4 p-3">
    <form action="/directory.php" method="GET" class="row g-3">
        <div class="col-md-6">
            <label class="form-label small fw-bold">Search Employees</label>
            <div class="input-group"><span class="input-group-text"><i class="bi bi-search"></i></span><input type="text" class="form-control" name="search" value="${escapeHtml(search)}" placeholder="Search by name, position, code..."></div>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-bold">Department</label>
            <select class="form-select" name="department_id">
                <option value="0">All Departments</option>
                ${db.departments.map(d => `<option value="${d.id}" ${deptId === d.id ? 'selected' : ''}>${escapeHtml(d.name)}</option>`).join('')}
            </select>
        </div>
        <div class="col-md-2 d-flex align-items-end"><button type="submit" class="btn btn-primary w-100 fw-semibold"><i class="bi bi-funnel me-1"></i>Filter</button></div>
    </form>
</div>

<div class="row g-4 mb-4">
    ${filtered.map(emp => {
        const dept = db.departments.find(d => d.id === emp.department_id) || db.departments[0];
        const usr = db.users.find(u => u.id === emp.user_id) || db.users[0];
        return `
        <div class="col-md-6 col-lg-4">
            <div class="card hub-card h-100">
                <div class="card-body text-center p-4">
                    <div class="avatar-placeholder mb-3" style="width: 72px; height: 72px; font-size: 1.6rem;">${emp.first_name[0]}${emp.last_name[0]}</div>
                    <h5 class="card-title fw-bold mb-1">${escapeHtml(emp.first_name)} ${escapeHtml(emp.last_name)}</h5>
                    <p class="text-primary small fw-semibold mb-2">${escapeHtml(emp.position)}</p>
                    <div class="mb-3"><span class="badge badge-dept">${escapeHtml(dept.name)}</span> <span class="badge bg-light text-dark border ms-1"><code>${escapeHtml(usr.employee_code)}</code></span></div>
                    <ul class="list-unstyled small text-muted text-start mb-4 bg-light p-3 rounded">
                        <li class="mb-1"><i class="bi bi-envelope-at me-2"></i>${escapeHtml(usr.email)}</li>
                        <li class="mb-1"><i class="bi bi-telephone me-2"></i>${escapeHtml(emp.phone)}</li>
                        <li><i class="bi bi-geo-alt me-2"></i>${escapeHtml(emp.office_location)}</li>
                    </ul>
                    <a href="/profile.php?id=${emp.id}" class="btn btn-outline-primary btn-sm w-100 fw-semibold"><i class="bi bi-eye me-1"></i>View Full Profile</a>
                </div>
            </div>
        </div>`;
    }).join('')}
</div>
`);
            res.write(renderFooter());
            return res.end();
        }

        // ROUTE: Profile
        if (pathname === '/profile.php') {
            const empId = parseInt(parsedUrl.query.id || '1');
            const emp = db.employees.find(e => e.id === empId) || db.employees[0];
            const dept = db.departments.find(d => d.id === emp.department_id) || db.departments[0];
            const usr = db.users.find(u => u.id === emp.user_id) || db.users[0];

            res.writeHead(200, { 'Content-Type': 'text/html' });
            res.write(renderHeader('Employee Profile', session));
            res.write(`
<nav aria-label="breadcrumb" class="mb-4"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="/dashboard.php">Dashboard</a></li><li class="breadcrumb-item"><a href="/directory.php">Directory</a></li><li class="breadcrumb-item active">${escapeHtml(emp.first_name)} ${escapeHtml(emp.last_name)}</li></ol></nav>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card hub-card text-center p-4">
            <div class="avatar-placeholder mb-3">${emp.first_name[0]}${emp.last_name[0]}</div>
            <h4 class="fw-bold mb-1">${escapeHtml(emp.first_name)} ${escapeHtml(emp.last_name)}</h4>
            <p class="text-primary fw-semibold mb-2">${escapeHtml(emp.position)}</p>
            <div class="mb-3"><span class="badge badge-dept me-1">${escapeHtml(dept.name)}</span> <span class="badge bg-dark">ID: ${escapeHtml(usr.employee_code)}</span></div>
            <hr>
            <div class="text-start">
                <h6 class="text-uppercase text-muted small fw-bold mb-3">Contact Details</h6>
                <p class="mb-2"><i class="bi bi-envelope text-primary me-2"></i>${escapeHtml(usr.email)}</p>
                <p class="mb-2"><i class="bi bi-telephone text-primary me-2"></i>${escapeHtml(emp.phone)}</p>
                <p class="mb-0"><i class="bi bi-geo-alt text-primary me-2"></i>${escapeHtml(emp.office_location)}</p>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card hub-card mb-4">
            <div class="card-header bg-white py-3"><h5 class="mb-0 fw-bold"><i class="bi bi-person-vcard text-primary me-2"></i>Employment Details</h5></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6"><label class="small text-muted d-block">Department</label><span class="fw-semibold text-dark">${escapeHtml(dept.name)} (${escapeHtml(dept.code)})</span></div>
                    <div class="col-sm-6"><label class="small text-muted d-block">Line Manager</label><span class="fw-semibold text-dark">${escapeHtml(emp.manager_name)}</span></div>
                    <div class="col-sm-6"><label class="small text-muted d-block">Department Location</label><span class="fw-semibold text-dark">${escapeHtml(dept.location)}</span></div>
                    <div class="col-sm-6"><label class="small text-muted d-block">Hire Date</label><span class="fw-semibold text-dark">${escapeHtml(emp.hire_date)}</span></div>
                </div>
            </div>
        </div>
    </div>
</div>
`);
            res.write(renderFooter());
            return res.end();
        }

        // ROUTE: Documents & Downloads
        if (pathname === '/documents.php') {
            if (parsedUrl.query.download) {
                res.writeHead(200, {
                    'Content-Type': 'text/plain',
                    'Content-Disposition': `attachment; filename="Document_${parsedUrl.query.download}.txt"`
                });
                res.write("=== EMPLOYEE HUB EDUCATIONAL DOCUMENT SAMPLE ===\n\nThis is a sample document download for the training environment.");
                return res.end();
            }

            res.writeHead(200, { 'Content-Type': 'text/html' });
            res.write(renderHeader('Document Management', session));
            res.write(`
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h2 class="h3 font-weight-bold mb-1"><i class="bi bi-file-earmark-arrow-up text-primary me-2"></i>Document Management</h2><p class="text-muted mb-0">Upload and access corporate policies and forms.</p></div>
</div>
<div class="card hub-card">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center"><h5 class="mb-0 fw-bold"><i class="bi bi-files me-2 text-primary"></i>Available Documents</h5></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Document Title</th><th>Category</th><th>Uploaded By</th><th>Date</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    ${db.documents.map(d => `
                        <tr>
                            <td><div class="fw-bold text-dark">${escapeHtml(d.title)}</div><small class="text-muted">${escapeHtml(d.original_name)}</small></td>
                            <td><span class="badge bg-light text-dark border">${escapeHtml(d.category)}</span></td>
                            <td><small>${escapeHtml(d.uploaded_by)}</small></td>
                            <td><small class="text-muted">${d.created_at}</small></td>
                            <td class="text-end"><a href="/documents.php?download=${d.id}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download me-1"></i>Download</a></td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        </div>
    </div>
</div>
`);
            res.write(renderFooter());
            return res.end();
        }

        // ROUTE: Admin Area Routes
        if (pathname.startsWith('/admin/')) {
            if (session.role_id !== 1) {
                res.writeHead(302, { 'Location': '/dashboard.php' });
                return res.end();
            }

            res.writeHead(200, { 'Content-Type': 'text/html' });
            res.write(renderHeader('Administration Area', session));
            res.write(`
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h2 class="h3 font-weight-bold mb-1 text-danger"><i class="bi bi-shield-lock-fill me-2"></i>Administration Area</h2><p class="text-muted mb-0">Corporate governance and security logs.</p></div>
    <span class="badge bg-danger p-2">Administrator Active</span>
</div>
<div class="row g-4 mb-4">
    <div class="col-md-4"><div class="card hub-card p-3"><span class="text-muted small fw-bold">TOTAL EMPLOYEES</span><h3 class="fw-bold text-dark mt-1">${db.employees.length}</h3></div></div>
    <div class="col-md-4"><div class="card hub-card p-3"><span class="text-muted small fw-bold">DEPARTMENTS</span><h3 class="fw-bold text-dark mt-1">${db.departments.length}</h3></div></div>
    <div class="col-md-4"><div class="card hub-card p-3"><span class="text-muted small fw-bold">DOCUMENTS</span><h3 class="fw-bold text-dark mt-1">${db.documents.length}</h3></div></div>
</div>
<div class="card hub-card">
    <div class="card-header bg-white py-3"><h5 class="mb-0 fw-bold text-dark"><i class="bi bi-journal-text me-2"></i>Recent System Audit Logs</h5></div>
    <div class="card-body p-0">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-dark"><tr><th>#ID</th><th>Timestamp</th><th>User</th><th>Action</th><th>Details</th></tr></thead>
            <tbody>
                ${db.logs.map(l => `<tr><td>#${l.id}</td><td>${l.timestamp}</td><td><code>${escapeHtml(l.code)}</code></td><td><span class="badge bg-light text-dark border">${escapeHtml(l.action)}</span></td><td>${escapeHtml(l.details)}</td></tr>`).join('')}
            </tbody>
        </table>
    </div>
</div>
`);
            res.write(renderFooter());
            return res.end();
        }

        // Default 404 Fallback Redirect to Home
        res.writeHead(302, { 'Location': '/home.php' });
        return res.end();
    });
});

server.listen(PORT, HOST, () => {
    console.log(`Employee Hub server running live at http://${HOST}:${PORT}`);
});
