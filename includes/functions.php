<?php
/**
 * includes/functions.php
 * ------------------------------------------------------------------
 * Reusable helper functions for the whole application.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../config/database.php';

// ==================== CSRF Protection ====================

/**
 * generateCSRFToken()
 * Creates a one-time token stored in the session.
 * Embed this in every form with a hidden input field.
 */
function generateCSRFToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * validateCSRFToken()
 * Checks that the submitted token matches the session token.
 * Call this at the top of every POST handler.
 */
function validateCSRFToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * csrfField()
 * Returns the HTML for a hidden CSRF input field.
 */
function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generateCSRFToken()) . '">';
}

// ==================== Flash Messages ====================

/**
 * setFlash()
 * Saves a one-time message in the session (shown on the next page load).
 * @param string $type  'success' | 'danger' | 'warning' | 'info'
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * getFlash()
 * Retrieves and clears the flash message.
 * Returns null if there is no message.
 */
function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * displayFlash()
 * Echoes a Bootstrap alert if a flash message exists.
 */
function displayFlash(): void {
    $flash = getFlash();
    if ($flash) {
        echo '<div class="alert alert-' . htmlspecialchars($flash['type'])
           . ' alert-dismissible fade show" role="alert">'
           . htmlspecialchars($flash['message'])
           . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>'
           . '</div>';
    }
}

// ==================== Input Sanitization ====================

/**
 * sanitize()
 * Trims whitespace and converts special HTML characters to entities.
 * Always use this before displaying user input on a page.
 */
function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * cleanInput()
 * Trims whitespace from a value (use before saving to DB).
 */
function cleanInput(string $input): string {
    return trim($input);
}

// ==================== Money Formatting ====================

/**
 * formatCurrency()
 * Formats a number as Indian Rupees (₹1,23,456.78).
 */
function formatCurrency(float $amount): string {
    return '₹' . number_format($amount, 2);
}

// ==================== Transaction Helpers ====================

/**
 * getCategories()
 * Returns expense and income category lists.
 */
function getCategories(): array {
    return [
        'expense' => ['Food', 'Transportation', 'Shopping', 'Education', 'Entertainment', 'Healthcare', 'Bills', 'Other'],
        'income'  => ['Salary', 'Freelancing', 'Business', 'Pocket Money', 'Other'],
    ];
}

/**
 * getCategoryIcon()
 * Maps a category name to a Bootstrap Icon class.
 */
function getCategoryIcon(string $category): string {
    $icons = [
        'Food'           => 'bi-egg-fried',
        'Transportation' => 'bi-bus-front',
        'Shopping'       => 'bi-bag',
        'Education'      => 'bi-book',
        'Entertainment'  => 'bi-controller',
        'Healthcare'     => 'bi-heart-pulse',
        'Bills'          => 'bi-receipt',
        'Salary'         => 'bi-briefcase',
        'Freelancing'    => 'bi-laptop',
        'Business'       => 'bi-graph-up-arrow',
        'Pocket Money'   => 'bi-piggy-bank',
        'Other'          => 'bi-three-dots',
    ];
    return $icons[$category] ?? 'bi-currency-rupee';
}

// ==================== Dashboard Summary ====================

/**
 * getDashboardSummary()
 * Fetches total income, expenses, balance, and transaction count for a user.
 */
function getDashboardSummary(int $userId): array {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN type = 'income'  THEN amount ELSE 0 END), 0) AS total_income,
            COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS total_expenses,
            COUNT(*) AS total_transactions
        FROM transactions
        WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    $row['balance'] = $row['total_income'] - $row['total_expenses'];
    return $row;
}

/**
 * getRecentTransactions()
 * Returns the N most recent transactions for a user.
 */
function getRecentTransactions(int $userId, int $limit = 10): array {
    $pdo  = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT * FROM transactions
        WHERE user_id = ?
        ORDER BY transaction_date DESC, created_at DESC
        LIMIT ?
    ");
    $stmt->execute([$userId, $limit]);
    return $stmt->fetchAll();
}

/**
 * getMonthlySummary()
 * Returns monthly income and expense totals for the last 6 months.
 */
// function getMonthlySummary(int $userId): array {
//     $pdo  = getDBConnection();
//     $stmt = $pdo->prepare("
//         SELECT
//             DATE_FORMAT(transaction_date, '%Y-%m') AS month,
//             DATE_FORMAT(transaction_date, '%b %Y')  AS month_label,
//             COALESCE(SUM(CASE WHEN type = 'income'  THEN amount ELSE 0 END), 0) AS income,
//             COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expenses
//         FROM transactions
//         WHERE user_id = ?
//           AND transaction_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
//         GROUP BY month
//         ORDER BY month ASC
//     ");
//     $stmt->execute([$userId]);
//     return $stmt->fetchAll();
// }

function getMonthlySummary(int $userId): array {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("
        SELECT
            DATE_FORMAT(transaction_date, '%Y-%m') AS month,
            DATE_FORMAT(transaction_date, '%b %Y') AS month_label,

            COALESCE(
                SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0
            ) AS income,

            COALESCE(
                SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0
            ) AS expenses

        FROM transactions

        WHERE user_id = ?
          AND transaction_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)

        GROUP BY
            DATE_FORMAT(transaction_date, '%Y-%m'),
            DATE_FORMAT(transaction_date, '%b %Y')

        ORDER BY month ASC
    ");

    $stmt->execute([$userId]);

    return $stmt->fetchAll();
}

/**
 * getCategoryBreakdown()
 * Returns expense totals grouped by category for the current month.
 */
function getCategoryBreakdown(int $userId): array {
    $pdo  = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT category, SUM(amount) AS total
        FROM transactions
        WHERE user_id = ?
          AND type = 'expense'
          AND MONTH(transaction_date) = MONTH(CURDATE())
          AND YEAR(transaction_date)  = YEAR(CURDATE())
        GROUP BY category
        ORDER BY total DESC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}
