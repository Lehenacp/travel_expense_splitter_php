-- ============================================
-- Travel Expense Splitter - Full Database
-- MySQL 5.7+ / MariaDB
-- Schema + Seed Data
-- ============================================

CREATE DATABASE IF NOT EXISTS travel_expense_splitter
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE travel_expense_splitter;

-- ============================================
-- Users
-- Roles: visitor | user | admin
-- Used by: auth.php (loginUser, currentUserRole),
--          functions.php (getUserById, getUserByEmail),
--          signup.php, profile.php, admin/users.php
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100)  NOT NULL,
    email         VARCHAR(255)  NOT NULL UNIQUE,
    password_hash VARCHAR(255)  NOT NULL,
    role          ENUM('visitor','user','admin') NOT NULL DEFAULT 'user',
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Categories
-- Used by: functions.php (getAllCategories),
--          expense_create.php, expense_edit.php,
--          admin/categories.php
-- ============================================
CREATE TABLE IF NOT EXISTS categories (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Groups
-- Used by: functions.php (getGroupById, getUserGroups,
--          isGroupOwner, searchGroups),
--          group_create.php, group_detail.php,
--          index.php (public preview), admin/export.php
-- ============================================
CREATE TABLE IF NOT EXISTS `groups` (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    description TEXT,
    owner_id    INT          NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Group Members
-- Roles: owner | member
-- Used by: functions.php (getGroupMembers,
--          isGroupMember, isGroupOwner, getUserGroups),
--          group_create.php, group_invite.php,
--          admin/export.php
-- ============================================
CREATE TABLE IF NOT EXISTS group_members (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    group_id INT NOT NULL,
    user_id  INT NOT NULL,
    role     ENUM('owner','member') NOT NULL DEFAULT 'member',
    UNIQUE KEY unique_membership (group_id, user_id),
    FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)  REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Expenses
-- Statuses: pending | approved | rejected
-- Used by: functions.php (getGroupExpenses,
--          getExpenseById, recalculateBalances,
--          searchExpenses),
--          expense_create.php, expense_edit.php,
--          expense_delete.php, expense_detail.php,
--          dashboard.php, admin/export.php,
--          admin/categories.php (usage count)
-- ============================================
CREATE TABLE IF NOT EXISTS expenses (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    group_id    INT            NOT NULL,
    user_id     INT            NOT NULL,
    title       VARCHAR(255)   NOT NULL,
    amount      DECIMAL(10,2)  NOT NULL,
    category_id INT            DEFAULT NULL,
    status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at  DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id)    REFERENCES `groups`(id)    ON DELETE CASCADE,
    FOREIGN KEY (user_id)     REFERENCES users(id)       ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Split Rules
-- Used by: functions.php (getSplitRules,
--          recalculateBalances),
--          expense_create.php, expense_edit.php,
--          expense_detail.php
-- ============================================
CREATE TABLE IF NOT EXISTS split_rules (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    expense_id   INT           NOT NULL,
    member_id    INT           NOT NULL,
    share_amount DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (expense_id) REFERENCES expenses(id) ON DELETE CASCADE,
    FOREIGN KEY (member_id)  REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Balances  (recalculated by recalculateBalances())
-- Used by: functions.php (recalculateBalances,
--          getGroupBalances, suggestSettlements),
--          group_create.php, group_invite.php,
--          group_detail.php
-- ============================================
CREATE TABLE IF NOT EXISTS balances (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    group_id INT            NOT NULL,
    user_id  INT            NOT NULL,
    balance  DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    UNIQUE KEY unique_balance (group_id, user_id),
    FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)  REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Settlements
-- Statuses: pending | completed
-- Used by: functions.php (getGroupSettlements,
--          recalculateBalances, suggestSettlements),
--          settlement_create.php, settlement_complete.php,
--          group_detail.php
-- ============================================
CREATE TABLE IF NOT EXISTS settlements (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    group_id   INT            NOT NULL,
    from_user  INT            NOT NULL,
    to_user    INT            NOT NULL,
    amount     DECIMAL(10,2)  NOT NULL,
    status     ENUM('pending','completed') NOT NULL DEFAULT 'pending',
    created_at DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id)  REFERENCES `groups`(id) ON DELETE CASCADE,
    FOREIGN KEY (from_user) REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (to_user)   REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Notifications
-- Used by: functions.php (createNotification,
--          getUserNotifications,
--          getUnreadNotificationCount,
--          markNotificationsRead),
--          notifications.php, includes/header.php
-- ============================================
CREATE TABLE IF NOT EXISTS notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NOT NULL,
    message    VARCHAR(500) NOT NULL,
    is_read    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Comments
-- Used by: functions.php (getExpenseComments),
--          comment_add.php, expense_detail.php
-- ============================================
CREATE TABLE IF NOT EXISTS comments (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT  NOT NULL,
    expense_id INT  NOT NULL,
    message    TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (expense_id) REFERENCES expenses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================
-- Seed Data
-- ============================================

-- Default Categories
INSERT INTO categories (name) VALUES
('Transport'),
('Accommodation'),
('Food & Drinks'),
('Activities'),
('Shopping'),
('Other');

-- Demo Users
-- Passwords are all "password123" hashed with PHP password_hash()
-- $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
INSERT INTO users (name, email, password_hash, role) VALUES
('Admin User',   'admin@demo.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Alice Martin', 'alice@demo.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Bob Johnson',  'bob@demo.com',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Carol Smith',  'carol@demo.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Dave Wilson',  'dave@demo.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

-- Demo Groups
INSERT INTO `groups` (name, description, owner_id) VALUES
('Paris Trip 2026', 'Weekend trip to Paris with friends', 2),
('Beach Vacation',  'Summer beach getaway',               3);

-- Group Members
INSERT INTO group_members (group_id, user_id, role) VALUES
(1, 2, 'owner'),
(1, 3, 'member'),
(1, 4, 'member'),
(1, 5, 'member'),
(2, 3, 'owner'),
(2, 2, 'member'),
(2, 5, 'member');

-- Demo Expenses
INSERT INTO expenses (group_id, user_id, title, amount, category_id, status) VALUES
(1, 2, 'Train tickets to Paris',  240.00, 1, 'approved'),
(1, 3, 'Hotel 2 nights',          480.00, 2, 'approved'),
(1, 4, 'Dinner at Le Comptoir',    96.00, 3, 'approved'),
(1, 5, 'Museum entrance fees',     60.00, 4, 'pending'),
(2, 3, 'Airbnb rental',           600.00, 2, 'approved'),
(2, 2, 'Groceries',               120.00, 3, 'approved');

-- Split Rules (equal splits)
-- Expense 1: Train tickets 240 / 4 = 60 each
INSERT INTO split_rules (expense_id, member_id, share_amount) VALUES
(1, 2, 60.00), (1, 3, 60.00), (1, 4, 60.00), (1, 5, 60.00);

-- Expense 2: Hotel 480 / 4 = 120 each
INSERT INTO split_rules (expense_id, member_id, share_amount) VALUES
(2, 2, 120.00), (2, 3, 120.00), (2, 4, 120.00), (2, 5, 120.00);

-- Expense 3: Dinner 96 / 4 = 24 each
INSERT INTO split_rules (expense_id, member_id, share_amount) VALUES
(3, 2, 24.00), (3, 3, 24.00), (3, 4, 24.00), (3, 5, 24.00);

-- Expense 4: Museum 60 / 4 = 15 each
INSERT INTO split_rules (expense_id, member_id, share_amount) VALUES
(4, 2, 15.00), (4, 3, 15.00), (4, 4, 15.00), (4, 5, 15.00);

-- Expense 5: Airbnb 600 / 3 = 200 each
INSERT INTO split_rules (expense_id, member_id, share_amount) VALUES
(5, 3, 200.00), (5, 2, 200.00), (5, 5, 200.00);

-- Expense 6: Groceries 120 / 3 = 40 each
INSERT INTO split_rules (expense_id, member_id, share_amount) VALUES
(6, 3, 40.00), (6, 2, 40.00), (6, 5, 40.00);

-- Demo Balances (Group 1)
-- Alice paid 240, owes 219 → balance +21
-- Bob paid 480, owes 219 → balance +261
-- Carol paid 96, owes 219 → balance -123
-- Dave paid 60, owes 219 → balance -159
INSERT INTO balances (group_id, user_id, balance) VALUES
(1, 2,   21.00),
(1, 3,  261.00),
(1, 4, -123.00),
(1, 5, -159.00);

-- Demo Settlement
INSERT INTO settlements (group_id, from_user, to_user, amount, status) VALUES
(1, 5, 3, 159.00, 'pending');

-- Demo Notifications
INSERT INTO notifications (user_id, message) VALUES
(2, 'Welcome to Travel Expense Splitter!'),
(3, 'You were added to "Paris Trip 2026".'),
(4, 'Alice created a new expense: Train tickets to Paris.'),
(5, 'A settlement of 159.00 EUR has been suggested.');

-- Demo Comments
INSERT INTO comments (user_id, expense_id, message) VALUES
(3, 1, 'Great deal on the train tickets!'),
(4, 2, 'The hotel was fantastic, thanks Bob!'),
(2, 3, 'Dinner was amazing.');
