-- ============================================================
-- Personal Expense Tracker - Database Setup
-- Run this file in phpMyAdmin or MySQL CLI
-- ============================================================

-- Create and select the database
CREATE DATABASE IF NOT EXISTS expense_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE expense_tracker;

-- ============================================================
-- Table: users
-- Stores registered user accounts
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    name        VARCHAR(100)    NOT NULL,
    email       VARCHAR(150)    NOT NULL,
    password    VARCHAR(255)    NOT NULL,              -- bcrypt hash
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Table: transactions
-- Stores every income / expense record for a user
-- ============================================================
CREATE TABLE IF NOT EXISTS transactions (
    id               INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    user_id          INT UNSIGNED    NOT NULL,
    title            VARCHAR(150)    NOT NULL,
    amount           DECIMAL(12, 2)  NOT NULL,
    type             ENUM('income','expense') NOT NULL,
    category         VARCHAR(50)     NOT NULL,
    transaction_date DATE            NOT NULL,
    description      TEXT            NULL,
    created_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_user_id        (user_id),
    KEY idx_type           (type),
    KEY idx_category       (category),
    KEY idx_date           (transaction_date),
    CONSTRAINT fk_transactions_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Demo user  (password: demo1234)
-- Remove this block before going to production
-- ============================================================
INSERT INTO users (name, email, password) VALUES
('Demo User', 'demo@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- A handful of sample transactions for the demo user (id = 1)
INSERT INTO transactions (user_id, title, amount, type, category, transaction_date, description) VALUES
(1, 'Monthly Salary',   50000.00, 'income',  'Salary',         '2026-11-01', 'November salary'),
(1, 'Freelance Work',   8000.00,  'income',  'Freelancing',    '2026-11-05', 'Web design project'),
(1, 'Grocery Shopping', 2500.00,  'expense', 'Food',           '2026-11-02', 'Monthly groceries'),
(1, 'Electricity Bill', 1200.00,  'expense', 'Bills',          '2026-11-03', 'November electricity'),
(1, 'Bus Pass',         600.00,   'expense', 'Transportation', '2026-11-04', 'Monthly bus pass'),
(1, 'Online Course',    1999.00,  'expense', 'Education',      '2026-11-06', 'PHP course on Udemy'),
(1, 'Movie Night',      800.00,   'expense', 'Entertainment',  '2026-11-08', 'Cinema with friends'),
(1, 'Medical Checkup',  500.00,   'expense', 'Healthcare',     '2026-11-10', 'General physician'),
(1, 'Amazon Shopping',  3200.00,  'expense', 'Shopping',       '2026-11-12', 'Clothes and accessories'),
(1, 'Pocket Money',     2000.00,  'income',  'Pocket Money',   '2026-11-15', 'From parents');
