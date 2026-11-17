# 💰 Personal Expense Tracker

A complete, beginner-friendly **Personal Finance Management Web App** built with **Core PHP**, **MySQL**, **Bootstrap 5**, and **Chart.js**.

---

## 📁 Project Structure

```
expense-tracker/
├── config/
│   └── database.php          ← DB connection (PDO)
├── includes/
│   ├── auth.php              ← Session helpers
│   ├── functions.php         ← Reusable PHP functions
│   ├── header.php            ← HTML <head> + navbar
│   ├── sidebar.php           ← Left navigation
│   └── footer.php            ← Scripts + closing tags
├── assets/
│   ├── css/style.css         ← Custom styles
│   └── js/script.js          ← Client-side JS
├── auth/
│   ├── login.php             ← Login page
│   ├── register.php          ← Registration page
│   └── logout.php            ← Session destroyer
├── transactions/
│   ├── add.php               ← Add transaction
│   ├── view.php              ← List + filter + search
│   ├── edit.php              ← Edit transaction
│   └── delete.php            ← Delete transaction
├── dashboard.php             ← Main dashboard + charts
├── reports.php               ← Monthly reports + charts
├── profile.php               ← User profile / password
├── index.php                 ← Entry point redirect
└── database.sql              ← DB schema + sample data
```

---

## 🚀 Installation Guide (XAMPP)

### Step 1 — Install XAMPP
Download and install [XAMPP](https://www.apachefriends.org/) for Windows.

### Step 2 — Copy the Project
Copy the `expense-tracker` folder to:
```
C:\xampp\htdocs\expense-tracker\
```

### Step 3 — Start XAMPP Services
Open **XAMPP Control Panel** and start:
- ✅ **Apache**
- ✅ **MySQL**

### Step 4 — Import the Database
1. Open your browser → go to [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
2. Click **New** → create a database named `expense_tracker`
3. Select `expense_tracker` → click the **Import** tab
4. Click **Choose File** → select `database.sql` from the project folder
5. Click **Import** (scroll to the bottom)

### Step 5 — Configure Database Credentials
Open `config/database.php` and update if needed:
```php
define('DB_USER', 'root');   // Your MySQL username
define('DB_PASS', '');       // Your MySQL password (blank by default in XAMPP)
```

### Step 6 — Run the App
Open your browser and navigate to:
```
http://localhost/expense-tracker/
```

---

## 🔐 Demo Login Credentials

| Field    | Value               |
|----------|---------------------|
| Email    | `demo@example.com`  |
| Password | `demo1234`          |

---

## ✨ Features

| Feature                   | Details                                              |
|---------------------------|------------------------------------------------------|
| 🔐 Authentication          | Register, Login, Logout with secure bcrypt hashing   |
| 📊 Dashboard               | Summary cards, bar chart, doughnut chart             |
| ➕ Add Transaction         | Income / Expense with category and date              |
| 📋 Manage Transactions     | Search, filter by type/category/date, pagination     |
| ✏️ Edit & Delete           | With ownership verification + delete confirmation    |
| 📈 Reports                 | Monthly summary, 12-month trend, category pie chart  |
| 👤 Profile                 | Update name/email, change password                   |
| 📱 Responsive              | Mobile sidebar toggle, Bootstrap 5 grid              |
| 🛡️ Security                | CSRF tokens, PDO prepared statements, session guard  |

---

## 🗄️ Database Tables

### `users`
| Column      | Type          | Notes              |
|-------------|---------------|--------------------|
| id          | INT (PK, AI)  | Primary key        |
| name        | VARCHAR(100)  | Full name          |
| email       | VARCHAR(150)  | Unique             |
| password    | VARCHAR(255)  | bcrypt hash        |
| created_at  | DATETIME      | Auto timestamp     |

### `transactions`
| Column           | Type            | Notes                       |
|------------------|-----------------|-----------------------------|
| id               | INT (PK, AI)    | Primary key                 |
| user_id          | INT (FK)        | References users.id         |
| title            | VARCHAR(150)    | Transaction title           |
| amount           | DECIMAL(12,2)   | Positive amount             |
| type             | ENUM            | 'income' or 'expense'       |
| category         | VARCHAR(50)     | Expense/income category     |
| transaction_date | DATE            | Date of transaction         |
| description      | TEXT            | Optional note               |
| created_at       | DATETIME        | Auto timestamp              |

---

## 📚 PHP & MySQL Concepts Used

### PHP Concepts
1. **Sessions** — `session_start()`, `$_SESSION` for user authentication
2. **PDO** — PHP Data Objects for secure database interaction
3. **Prepared Statements** — Prevent SQL injection (`$stmt->prepare()`, `execute()`)
4. **password_hash / password_verify** — Secure password storage
5. **Functions** — Reusable helper functions in `functions.php`
6. **Include / Require** — Modular code with `header.php`, `sidebar.php`, etc.
7. **CSRF Protection** — Token-based form security (`random_bytes`, `hash_equals`)
8. **Input Validation** — Server-side validation before database operations
9. **htmlspecialchars** — Output escaping to prevent XSS
10. **Header Redirect** — `header('Location: ...')` for page navigation
11. **Static Variables** — Singleton DB connection pattern
12. **Date Functions** — `date()`, `strtotime()` for date formatting
13. **Array Functions** — `array_column()`, `array_map()`, `implode()`
14. **GET / POST Superglobals** — Form data handling

### MySQL Concepts
1. **CREATE TABLE** — Table creation with constraints
2. **FOREIGN KEY** — Referential integrity between users and transactions
3. **ENUM** — Restricting column to specific values (`income`/`expense`)
4. **DECIMAL** — Precise monetary values
5. **INDEX** — Performance optimization on frequently queried columns
6. **GROUP BY** — Category and monthly aggregations
7. **CASE WHEN** — Conditional SUM for income vs expense
8. **COALESCE** — Default value when SUM returns NULL
9. **DATE_FORMAT** — Formatting dates in SQL queries
10. **DATE_SUB** — Calculating date ranges (last 6/12 months)
11. **LIKE** — Pattern matching for search
12. **ORDER BY / LIMIT / OFFSET** — Sorting and pagination
13. **ON DELETE CASCADE** — Automatically delete transactions when user is deleted

---

## 🎓 Module Explanations (for Viva)

### 1. User Authentication
- Uses PHP sessions to track logged-in users
- Passwords are stored as bcrypt hashes — never as plain text
- `password_hash()` creates the hash; `password_verify()` checks it
- `requireLogin()` redirects unauthenticated users

### 2. CSRF Protection
- Each form contains a hidden token from `$_SESSION['csrf_token']`
- On POST, the token is verified with `hash_equals()` (timing-safe comparison)
- Prevents cross-site request forgery attacks

### 3. PDO Prepared Statements
- Separates SQL logic from user data
- `?` placeholders are filled in by `execute([$value])` — the driver escapes them
- Prevents SQL injection attacks

### 4. Dashboard Charts
- Chart.js receives data as PHP-generated JSON arrays
- Monthly bar chart shows income vs expenses for last 6 months
- Doughnut chart shows current month's expense breakdown

### 5. Transaction Ownership Verification
- Every query that reads/edits/deletes a transaction includes `AND user_id = ?`
- Prevents one user from accessing another user's data

---

## 🛠️ Troubleshooting

| Problem | Solution |
|---------|----------|
| "DB Connection Failed" | Check credentials in `config/database.php` |
| Blank page | Enable PHP error display or check Apache error log |
| Charts not showing | Ensure internet access (Chart.js loads from CDN) |
| Session issues | Make sure `session_start()` is called before any output |
| Import fails | Ensure the database `expense_tracker` exists before importing |

---

*Built with ❤️ using PHP, MySQL, Bootstrap 5 & Chart.js*
