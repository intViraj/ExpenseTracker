<?php
/**
 * transactions/view.php
 * ------------------------------------------------------------------
 * View all transactions with search, filter, and pagination.
 * ------------------------------------------------------------------
 */
$pageTitle = 'All Transactions';
require_once __DIR__ . '/../includes/header.php';

$userId     = getCurrentUserId();
$categories = getCategories();
$pdo        = getDBConnection();

// --- Filters from GET params ---
$search    = cleanInput($_GET['search']   ?? '');
$typeFilter = cleanInput($_GET['type']    ?? '');
$catFilter  = cleanInput($_GET['category'] ?? '');
$dateFrom  = cleanInput($_GET['date_from'] ?? '');
$dateTo    = cleanInput($_GET['date_to']   ?? '');

// --- Pagination ---
$perPage     = 10;
$currentPage = max(1, (int)($_GET['page'] ?? 1));
$offset      = ($currentPage - 1) * $perPage;

// --- Build dynamic query ---
$where  = ['user_id = ?'];
$params = [$userId];

if ($search) {
    $where[]  = 'title LIKE ?';
    $params[] = '%' . $search . '%';
}
if ($typeFilter && in_array($typeFilter, ['income','expense'])) {
    $where[]  = 'type = ?';
    $params[] = $typeFilter;
}
if ($catFilter) {
    $where[]  = 'category = ?';
    $params[] = $catFilter;
}
if ($dateFrom) {
    $where[]  = 'transaction_date >= ?';
    $params[] = $dateFrom;
}
if ($dateTo) {
    $where[]  = 'transaction_date <= ?';
    $params[] = $dateTo;
}

$whereSQL = 'WHERE ' . implode(' AND ', $where);

// Count total rows for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM transactions $whereSQL");
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = (int) ceil($totalRows / $perPage);

// Fetch current page rows
$params[] = $perPage;
$params[] = $offset;
$stmt = $pdo->prepare("
    SELECT * FROM transactions $whereSQL
    ORDER BY transaction_date DESC, created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// All categories for filter dropdown
$allCats = array_merge($categories['expense'], $categories['income']);

// Build query string helper (preserves existing filters when paginating)
function buildQuery(array $overrides = []): string {
    $params = array_merge([
        'search'    => $_GET['search']    ?? '',
        'type'      => $_GET['type']      ?? '',
        'category'  => $_GET['category']  ?? '',
        'date_from' => $_GET['date_from'] ?? '',
        'date_to'   => $_GET['date_to']   ?? '',
        'page'      => $_GET['page']      ?? 1,
    ], $overrides);
    return '?' . http_build_query(array_filter($params, fn($v) => $v !== ''));
}
?>

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<div class="main-content flex-grow-1 p-3 p-md-5">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-0">All Transactions</h4>
            <p class="text-muted small mb-0"><?= $totalRows ?> record(s) found</p>
        </div>
        <a href="add.php" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle me-1"></i> Add New
        </a>
    </div>

    <?php displayFlash(); ?>

    <!-- ===== Filters ===== -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-2 align-items-end" id="filterForm">
                <!-- Search -->
                <div class="col-12 col-sm-6 col-md-3">
                    <label class="form-label small fw-semibold mb-1">Search Title</label>
                    <input type="text" name="search" class="form-control form-control-sm"
                           placeholder="Search..." value="<?= sanitize($search) ?>">
                </div>
                <!-- Type -->
                <div class="col-6 col-sm-4 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Type</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        <option value="income"  <?= $typeFilter === 'income'  ? 'selected' : '' ?>>Income</option>
                        <option value="expense" <?= $typeFilter === 'expense' ? 'selected' : '' ?>>Expense</option>
                    </select>
                </div>
                <!-- Category -->
                <div class="col-6 col-sm-4 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Category</label>
                    <select name="category" class="form-select form-select-sm">
                        <option value="">All</option>
                        <?php foreach ($allCats as $cat): ?>
                            <option value="<?= sanitize($cat) ?>" <?= $catFilter === $cat ? 'selected' : '' ?>>
                                <?= sanitize($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <!-- Date From -->
                <div class="col-6 col-sm-4 col-md-2">
                    <label class="form-label small fw-semibold mb-1">From</label>
                    <input type="date" name="date_from" class="form-control form-control-sm"
                           value="<?= sanitize($dateFrom) ?>">
                </div>
                <!-- Date To -->
                <div class="col-6 col-sm-4 col-md-2">
                    <label class="form-label small fw-semibold mb-1">To</label>
                    <input type="date" name="date_to" class="form-control form-control-sm"
                           value="<?= sanitize($dateTo) ?>">
                </div>
                <!-- Buttons -->
                <div class="col-12 col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                        <i class="bi bi-search"></i>
                    </button>
                    <a href="view.php" class="btn btn-outline-secondary btn-sm flex-grow-1" title="Clear">
                        <i class="bi bi-x-circle"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- ===== Transactions Table ===== -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <?php if (empty($transactions)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-search fs-1 d-block mb-2 opacity-50"></i>
                    No transactions found. <a href="add.php">Add one now.</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Date</th>
                                <th>Type</th>
                                <th class="text-end">Amount</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $i => $tx): ?>
                            <tr>
                                <td class="text-muted small"><?= $offset + $i + 1 ?></td>
                                <td>
                                    <i class="bi <?= getCategoryIcon($tx['category']) ?> me-2 text-muted"></i>
                                    <span class="fw-semibold"><?= sanitize($tx['title']) ?></span>
                                    <?php if ($tx['description']): ?>
                                        <div class="text-muted small"><?= sanitize(mb_strimwidth($tx['description'], 0, 50, '...')) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-secondary-subtle text-secondary"><?= sanitize($tx['category']) ?></span></td>
                                <td class="text-muted small"><?= date('d M Y', strtotime($tx['transaction_date'])) ?></td>
                                <td>
                                    <span class="badge <?= $tx['type'] === 'income' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                                        <i class="bi <?= $tx['type'] === 'income' ? 'bi-arrow-up' : 'bi-arrow-down' ?> me-1"></i>
                                        <?= ucfirst($tx['type']) ?>
                                    </span>
                                </td>
                                <td class="text-end fw-bold <?= $tx['type'] === 'income' ? 'text-success' : 'text-danger' ?>">
                                    <?= $tx['type'] === 'income' ? '+' : '-' ?><?= formatCurrency((float)$tx['amount']) ?>
                                </td>
                                <td class="text-center">
                                    <a href="edit.php?id=<?= (int)$tx['id'] ?>" class="btn btn-sm btn-outline-primary me-1" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="delete.php?id=<?= (int)$tx['id'] ?>" class="btn btn-sm btn-outline-danger confirm-delete" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-top">
                    <small class="text-muted">
                        Page <?= $currentPage ?> of <?= $totalPages ?>
                    </small>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= buildQuery(['page' => $currentPage - 1]) ?>">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= buildQuery(['page' => $p]) ?>"><?= $p ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= buildQuery(['page' => $currentPage + 1]) ?>">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                </div>
                <?php endif; ?>

            <?php endif; ?>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
