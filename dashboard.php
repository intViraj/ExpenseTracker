<?php
/**
 * dashboard.php
 * ------------------------------------------------------------------
 * Main dashboard: summary cards, recent transactions, charts.
 * ------------------------------------------------------------------
 */
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

$userId  = getCurrentUserId();
$summary = getDashboardSummary($userId);
$recent  = getRecentTransactions($userId, 8);
$monthly = getMonthlySummary($userId);
$catBreak = getCategoryBreakdown($userId);

// Prepare chart data as JSON
$monthLabels   = json_encode(array_column($monthly, 'month_label'));
$monthIncome   = json_encode(array_map('floatval', array_column($monthly, 'income')));
$monthExpenses = json_encode(array_map('floatval', array_column($monthly, 'expenses')));
$catLabels     = json_encode(array_column($catBreak, 'category'));
$catTotals     = json_encode(array_map('floatval', array_column($catBreak, 'total')));
?>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<!-- ===== Main Content ===== -->
<div class="main-content flex-grow-1 p-3 p-md-4">

    <!-- Page heading -->
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-0">Dashboard</h4>
            <p class="text-muted small mb-0">Welcome back, <?= sanitize(getCurrentUserName()) ?>!</p>
        </div>
        <a href="transactions/add.php" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle me-1"></i> Add Transaction
        </a>
    </div>

    <?php displayFlash(); ?>

    <!-- ===== Summary Cards ===== -->
    <div class="row g-3 mb-4">

        <!-- Total Income -->
        <div class="col-6 col-lg-3">
            <div class="card summary-card income-card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="card-subtitle small text-muted mb-1">Total Income</p>
                            <h5 class="fw-bold text-success mb-0">
                                <?= formatCurrency((float)$summary['total_income']) ?>
                            </h5>
                        </div>
                        <div class="summary-icon bg-success-subtle text-success">
                            <i class="bi bi-arrow-up-circle-fill"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Expenses -->
        <div class="col-6 col-lg-3">
            <div class="card summary-card expense-card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="card-subtitle small text-muted mb-1">Total Expenses</p>
                            <h5 class="fw-bold text-danger mb-0">
                                <?= formatCurrency((float)$summary['total_expenses']) ?>
                            </h5>
                        </div>
                        <div class="summary-icon bg-danger-subtle text-danger">
                            <i class="bi bi-arrow-down-circle-fill"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Balance -->
        <div class="col-6 col-lg-3">
            <div class="card summary-card balance-card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="card-subtitle small text-muted mb-1">Balance</p>
                            <h5 class="fw-bold <?= $summary['balance'] >= 0 ? 'text-primary' : 'text-danger' ?> mb-0">
                                <?= formatCurrency((float)$summary['balance']) ?>
                            </h5>
                        </div>
                        <div class="summary-icon bg-primary-subtle text-primary">
                            <i class="bi bi-wallet2"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transactions Count -->
        <div class="col-6 col-lg-3">
            <div class="card summary-card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="card-subtitle small text-muted mb-1">Transactions</p>
                            <h5 class="fw-bold text-info mb-0">
                                <?= (int)$summary['total_transactions'] ?>
                            </h5>
                        </div>
                        <div class="summary-icon bg-info-subtle text-info">
                            <i class="bi bi-receipt"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- end summary cards row -->

    <!-- ===== Charts Row ===== -->
    <div class="row g-3 mb-4">

        <!-- Monthly Income vs Expense Bar Chart -->
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 pb-0">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-bar-chart me-2 text-primary"></i>Monthly Overview (Last 6 Months)
                    </h6>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Category Doughnut Chart -->
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 pb-0">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-pie-chart me-2 text-purple"></i>Expenses by Category (This Month)
                    </h6>
                </div>
                <div class="card-body d-flex align-items-center justify-content-center">
                    <?php if (empty($catBreak)): ?>
                        <p class="text-muted text-center small mt-3">No expense data for this month.</p>
                    <?php else: ?>
                        <div class="chart-container">
                            <canvas id="categoryChart"></canvas>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div><!-- end charts row -->

    <!-- ===== Recent Transactions ===== -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0">
                <i class="bi bi-clock-history me-2 text-primary"></i>Recent Transactions
            </h6>
            <a href="transactions/view.php" class="btn btn-sm btn-outline-primary">View All</a>
        </div>
        <div class="card-body p-0">
            <?php if (empty($recent)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                    No transactions yet. <a href="transactions/add.php">Add your first one!</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Date</th>
                                <th>Type</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent as $tx): ?>
                            <tr>
                                <td>
                                    <i class="bi <?= getCategoryIcon($tx['category']) ?> me-2 text-muted"></i>
                                    <?= sanitize($tx['title']) ?>
                                </td>
                                <td><span class="badge bg-secondary-subtle text-secondary"><?= sanitize($tx['category']) ?></span></td>
                                <td class="text-muted small"><?= date('d M Y', strtotime($tx['transaction_date'])) ?></td>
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

</div><!-- end .main-content -->

<?php
// Pass chart data to JavaScript via inline script
$extraScripts = "
<script>
// ---- Monthly Bar Chart ----
const monthLabels   = $monthLabels;
const monthIncome   = $monthIncome;
const monthExpenses = $monthExpenses;

if (monthLabels.length > 0) {
    const ctx1 = document.getElementById('monthlyChart').getContext('2d');
    new Chart(ctx1, {
        type: 'bar',
        data: {
            labels: monthLabels,
            datasets: [
                {
                    label: 'Income',
                    data: monthIncome,
                    backgroundColor: 'rgba(25,135,84,0.7)',
                    borderRadius: 6
                },
                {
                    label: 'Expenses',
                    data: monthExpenses,
                    backgroundColor: 'rgba(220,53,69,0.7)',
                    borderRadius: 6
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

// ---- Category Doughnut Chart ----
const catLabels = $catLabels;
const catTotals = $catTotals;
const catColors = ['#6610f2','#0d6efd','#0dcaf0','#198754','#ffc107','#dc3545','#fd7e14','#6f42c1'];

if (catLabels.length > 0) {
    const ctx2 = document.getElementById('categoryChart').getContext('2d');
    new Chart(ctx2, {
        type: 'doughnut',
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
