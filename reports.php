<?php
/**
 * reports.php
 * ------------------------------------------------------------------
 * Financial reports with charts and monthly/category breakdowns.
 * ------------------------------------------------------------------
 */
$pageTitle = 'Reports';
require_once __DIR__ . '/includes/header.php';

$userId = getCurrentUserId();
$pdo    = getDBConnection();

// --- Date range filter (default: current month) ---
$year  = (int)($_GET['year']  ?? date('Y'));
$month = (int)($_GET['month'] ?? date('n'));

// Clamp to valid values
$year  = max(2000, min((int)date('Y'), $year));
$month = max(1,    min(12, $month));

$monthStart = sprintf('%04d-%02d-01', $year, $month);
$monthEnd   = date('Y-m-t', strtotime($monthStart));
$monthLabel = date('F Y', strtotime($monthStart));

// --- Monthly totals for selected month ---
$stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(CASE WHEN type = 'income'  THEN amount ELSE 0 END), 0) AS income,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expenses,
        COUNT(*) AS count
    FROM transactions
    WHERE user_id = ?
      AND transaction_date BETWEEN ? AND ?
");
$stmt->execute([$userId, $monthStart, $monthEnd]);
$monthSummary = $stmt->fetch();
$monthBalance = $monthSummary['income'] - $monthSummary['expenses'];

// --- Category breakdown for selected month ---
$stmt = $pdo->prepare("
    SELECT category, SUM(amount) AS total
    FROM transactions
    WHERE user_id = ? AND type = 'expense'
      AND transaction_date BETWEEN ? AND ?
    GROUP BY category ORDER BY total DESC
");
$stmt->execute([$userId, $monthStart, $monthEnd]);
$catBreakdown = $stmt->fetchAll();

// --- Last 12 months trend ---
// $stmt = $pdo->prepare("
//     SELECT
//         DATE_FORMAT(transaction_date, '%Y-%m') AS ym,
//         DATE_FORMAT(transaction_date, '%b %Y') AS label,
//         COALESCE(SUM(CASE WHEN type = 'income'  THEN amount ELSE 0 END), 0) AS income,
//         COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expenses
//     FROM transactions
//     WHERE user_id = ?
//       AND transaction_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
//     GROUP BY ym ORDER BY ym ASC
// ");
// $stmt->execute([$userId]);
// $trend = $stmt->fetchAll();


$stmt = $pdo->prepare("
    SELECT
        DATE_FORMAT(transaction_date, '%Y-%m') AS ym,
        DATE_FORMAT(transaction_date, '%b %Y') AS label,
        COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS income,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expenses
    FROM transactions
    WHERE user_id = ?
      AND transaction_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY
        DATE_FORMAT(transaction_date, '%Y-%m'),
        DATE_FORMAT(transaction_date, '%b %Y')
    ORDER BY ym ASC
");

$stmt->execute([$userId]);
$trend = $stmt->fetchAll();


// --- All transactions for selected month (date history) ---
$stmt = $pdo->prepare("
    SELECT * FROM transactions
    WHERE user_id = ? AND transaction_date BETWEEN ? AND ?
    ORDER BY transaction_date DESC
");
$stmt->execute([$userId, $monthStart, $monthEnd]);
$monthTransactions = $stmt->fetchAll();

// --- Chart data ---
$trendLabels   = json_encode(array_column($trend, 'label'));
$trendIncome   = json_encode(array_map('floatval', array_column($trend, 'income')));
$trendExpenses = json_encode(array_map('floatval', array_column($trend, 'expenses')));
$catLabels     = json_encode(array_column($catBreakdown, 'category'));
$catTotals     = json_encode(array_map('floatval', array_column($catBreakdown, 'total')));

// Build month/year dropdowns
$months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
?>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-content flex-grow-1 p-3 p-md-4">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-0">Reports</h4>
            <p class="text-muted small mb-0">Financial overview for <?= sanitize($monthLabel) ?></p>
        </div>
    </div>

    <?php displayFlash(); ?>

    <!-- Month/Year Filter -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-2">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-auto">
                    <label class="form-label small fw-semibold mb-1">Month</label>
                    <select name="month" class="form-select form-select-sm">
                        <?php foreach ($months as $i => $m): ?>
                            <option value="<?= $i+1 ?>" <?= $month === $i+1 ? 'selected' : '' ?>><?= $m ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <label class="form-label small fw-semibold mb-1">Year</label>
                    <select name="year" class="form-select form-select-sm">
                        <?php for ($y = (int)date('Y'); $y >= 2020; $y--): ?>
                            <option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-funnel me-1"></i> Apply
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm text-center">
                <div class="card-body">
                    <div class="fs-4 text-success fw-bold"><?= formatCurrency((float)$monthSummary['income']) ?></div>
                    <div class="text-muted small">Income</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm text-center">
                <div class="card-body">
                    <div class="fs-4 text-danger fw-bold"><?= formatCurrency((float)$monthSummary['expenses']) ?></div>
                    <div class="text-muted small">Expenses</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm text-center">
                <div class="card-body">
                    <div class="fs-4 <?= $monthBalance >= 0 ? 'text-primary' : 'text-danger' ?> fw-bold">
                        <?= formatCurrency((float)$monthBalance) ?>
                    </div>
                    <div class="text-muted small">Net Balance</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm text-center">
                <div class="card-body">
                    <div class="fs-4 text-info fw-bold"><?= (int)$monthSummary['count'] ?></div>
                    <div class="text-muted small">Transactions</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-3 mb-4">
        <!-- 12-month Trend Line Chart -->
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0">
                    <h6 class="fw-bold mb-0"><i class="bi bi-graph-up me-2 text-primary"></i>12-Month Income vs Expenses</h6>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Category Pie -->
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0">
                    <h6 class="fw-bold mb-0"><i class="bi bi-pie-chart me-2 text-purple"></i>Expense by Category</h6>
                </div>
                <div class="card-body d-flex align-items-center justify-content-center">
                    <?php if (empty($catBreakdown)): ?>
                        <p class="text-muted text-center small">No expense data for <?= sanitize($monthLabel) ?>.</p>
                    <?php else: ?>
                        <div class="chart-container">
                            <canvas id="catPieChart"></canvas>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Category Table -->
    <?php if (!empty($catBreakdown)): ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-0">
            <h6 class="fw-bold mb-0"><i class="bi bi-table me-2 text-primary"></i>Category-wise Expense Breakdown</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Category</th>
                            <th>Amount</th>
                            <th>% of Total</th>
                            <th style="width:200px">Progress</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $totalExpenses = (float)$monthSummary['expenses'];
                        foreach ($catBreakdown as $cat):
                            $pct = $totalExpenses > 0 ? round(($cat['total'] / $totalExpenses) * 100, 1) : 0;
                        ?>
                        <tr>
                            <td>
                                <i class="bi <?= getCategoryIcon($cat['category']) ?> me-2 text-muted"></i>
                                <?= sanitize($cat['category']) ?>
                            </td>
                            <td class="text-danger fw-semibold"><?= formatCurrency((float)$cat['total']) ?></td>
                            <td><?= $pct ?>%</td>
                            <td>
                                <div class="progress" style="height:8px">
                                    <div class="progress-bar bg-danger" style="width:<?= $pct ?>%"></div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Date-based Transaction History -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0">
            <h6 class="fw-bold mb-0">
                <i class="bi bi-calendar3 me-2 text-primary"></i>Transaction History — <?= sanitize($monthLabel) ?>
            </h6>
        </div>
        <div class="card-body p-0">
            <?php if (empty($monthTransactions)): ?>
                <div class="text-center py-4 text-muted small">No transactions for this period.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Date</th><th>Title</th><th>Category</th><th>Type</th><th class="text-end">Amount</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($monthTransactions as $tx): ?>
                            <tr>
                                <td class="text-muted small"><?= date('d M', strtotime($tx['transaction_date'])) ?></td>
                                <td><?= sanitize($tx['title']) ?></td>
                                <td><span class="badge bg-secondary-subtle text-secondary"><?= sanitize($tx['category']) ?></span></td>
                                <td>
                                    <span class="badge <?= $tx['type'] === 'income' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                                        <?= ucfirst($tx['type']) ?>
                                    </span>
                                </td>
                                <td class="text-end fw-semibold <?= $tx['type'] === 'income' ? 'text-success' : 'text-danger' ?>">
                                    <?= $tx['type'] === 'income' ? '+' : '-' ?><?= formatCurrency((float)$tx['amount']) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php
$extraScripts = "
<script>
// 12-month trend line chart
const trendLabels   = $trendLabels;
const trendIncome   = $trendIncome;
const trendExpenses = $trendExpenses;

if (trendLabels.length > 0) {
    const ctx = document.getElementById('trendChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: trendLabels,
            datasets: [
                {
                    label: 'Income',
                    data: trendIncome,
                    borderColor: '#198754',
                    backgroundColor: 'rgba(25,135,84,0.1)',
                    fill: true, tension: 0.3, pointRadius: 4
                },
                {
                    label: 'Expenses',
                    data: trendExpenses,
                    borderColor: '#dc3545',
                    backgroundColor: 'rgba(220,53,69,0.1)',
                    fill: true, tension: 0.3, pointRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'top' } },
            scales: { y: { beginAtZero: true } }
        }
    });
}

// Category pie chart
const catLabels = $catLabels;
const catTotals = $catTotals;
const catColors = ['#6610f2','#0d6efd','#0dcaf0','#198754','#ffc107','#dc3545','#fd7e14','#6f42c1'];

if (catLabels.length > 0) {
    const ctx2 = document.getElementById('catPieChart').getContext('2d');
    new Chart(ctx2, {
        type: 'pie',
        data: {
            labels: catLabels,
            datasets: [{
                data: catTotals,
                backgroundColor: catColors.slice(0, catLabels.length),
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } }
        }
    });
}
</script>
";
require_once __DIR__ . '/includes/footer.php';
?>
