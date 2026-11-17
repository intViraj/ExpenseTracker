<?php
/**
 * transactions/add.php
 * ------------------------------------------------------------------
 * Add a new income or expense transaction.
 * ------------------------------------------------------------------
 */
$pageTitle = 'Add Transaction';
require_once __DIR__ . '/../includes/header.php';

$userId     = getCurrentUserId();
$categories = getCategories();
$errors     = [];
$old        = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF check
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please refresh and try again.';
    } else {
        // Collect & sanitize inputs
        $title       = cleanInput($_POST['title']            ?? '');
        $amount      = cleanInput($_POST['amount']           ?? '');
        $type        = cleanInput($_POST['type']             ?? '');
        $category    = cleanInput($_POST['category']         ?? '');
        $date        = cleanInput($_POST['transaction_date'] ?? '');
        $description = cleanInput($_POST['description']      ?? '');
        $old         = compact('title', 'amount', 'type', 'category', 'date', 'description');

        // --- Server validation ---
        if (empty($title))                        $errors[] = 'Title is required.';
        if (!is_numeric($amount) || $amount <= 0) $errors[] = 'Enter a valid positive amount.';
        if (!in_array($type, ['income','expense'])) $errors[] = 'Select a valid type.';
        if (empty($category))                     $errors[] = 'Category is required.';
        if (empty($date) || !strtotime($date))    $errors[] = 'Enter a valid date.';

        // Validate category belongs to selected type
        if (empty($errors)) {
            $validCats = $categories[$type] ?? [];
            if (!in_array($category, $validCats)) $errors[] = 'Invalid category for selected type.';
        }

        if (empty($errors)) {
            $pdo  = getDBConnection();
            $stmt = $pdo->prepare("
                INSERT INTO transactions
                    (user_id, title, amount, type, category, transaction_date, description)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $userId,
                $title,
                (float)$amount,
                $type,
                $category,
                $date,
                $description ?: null
            ]);

            setFlash('success', 'Transaction added successfully!');
            header('Location: view.php');
            exit;
        }
    }
}
?>

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<div class="main-content flex-grow-1 p-3 p-md-4 mt-5">

    <div class="d-flex align-items-center mb-4">
        <a href="/view.php" class="btn btn-sm btn-outline-secondary me-3">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h4 class="fw-bold mb-0">Add Transaction</h4>
            <p class="text-muted small mb-0">Record a new income or expense</p>
        </div>
    </div>

    <?php displayFlash(); ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form method="POST" action="" novalidate id="addTransactionForm">
                <?= csrfField() ?>

                <!-- Type Toggle -->
                <div class="mb-4 text-center">
                    <div class="btn-group type-toggle" role="group">
                        <input type="radio" class="btn-check" name="type" id="typeExpense" value="expense"
                               <?= (!isset($old['type']) || $old['type'] === 'expense') ? 'checked' : '' ?>>
                        <label class="btn btn-outline-danger px-4" for="typeExpense">
                            <i class="bi bi-arrow-down-circle me-1"></i> Expense
                        </label>

                        <input type="radio" class="btn-check" name="type" id="typeIncome" value="income"
                               <?= (isset($old['type']) && $old['type'] === 'income') ? 'checked' : '' ?>>
                        <label class="btn btn-outline-success px-4" for="typeIncome">
                            <i class="bi bi-arrow-up-circle me-1"></i> Income
                        </label>
                    </div>
                </div>

                <div class="row g-3">

                    <!-- Title -->
                    <div class="col-12 col-md-6">
                        <label for="title" class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title" class="form-control"
                               placeholder="e.g. Monthly Rent"
                               value="<?= sanitize($old['title'] ?? '') ?>" required maxlength="150">
                    </div>

                    <!-- Amount -->
                    <div class="col-12 col-md-6">
                        <label for="amount" class="form-label fw-semibold">Amount (₹) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">₹</span>
                            <input type="number" id="amount" name="amount" class="form-control"
                                   placeholder="0.00" step="0.01" min="0.01"
                                   value="<?= sanitize($old['amount'] ?? '') ?>" required>
                        </div>
                    </div>

                    <!-- Category -->
                    <div class="col-12 col-md-6">
                        <label for="category" class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                        <select id="category" name="category" class="form-select" required>
                            <option value="">-- Select Category --</option>
                            <!-- Options populated dynamically by JS based on type -->
                            <?php
                            $allCats = array_merge($categories['expense'], $categories['income']);
                            $selCat  = $old['category'] ?? '';
                            foreach ($allCats as $cat):
                            ?>
                                <option value="<?= sanitize($cat) ?>"
                                    data-type="<?= in_array($cat, $categories['income']) ? 'income' : 'expense' ?>"
                                    <?= $selCat === $cat ? 'selected' : '' ?>>
                                    <?= sanitize($cat) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Date -->
                    <div class="col-12 col-md-6">
                        <label for="transaction_date" class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                        <input type="date" id="transaction_date" name="transaction_date" class="form-control"
                               value="<?= sanitize($old['date'] ?? date('Y-m-d')) ?>"
                               max="<?= date('Y-m-d') ?>" required>
                    </div>

                    <!-- Description -->
                    <div class="col-12">
                        <label for="description" class="form-label fw-semibold">Description <span class="text-muted small">(optional)</span></label>
                        <textarea id="description" name="description" class="form-control" rows="3"
                                  placeholder="Add a note..."><?= sanitize($old['description'] ?? '') ?></textarea>
                    </div>

                    <!-- Buttons -->
                    <div class="col-12 d-flex gap-2 mt-2">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check-circle me-1"></i> Save Transaction
                        </button>
                        <a href="view.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>

                </div><!-- end row -->
            </form>
        </div>
    </div>

</div>

<?php
$extraScripts = "
<script>
// Filter category options based on selected type
function filterCategories() {
    const type   = document.querySelector('input[name=\"type\"]:checked')?.value || 'expense';
    const select = document.getElementById('category');
    const opts   = select.querySelectorAll('option[data-type]');
    opts.forEach(opt => {
        opt.style.display = opt.dataset.type === type ? '' : 'none';
    });
    // Reset selection if current option doesn't match type
    const current = select.options[select.selectedIndex];
    if (current && current.dataset.type && current.dataset.type !== type) {
        select.value = '';
    }
}
document.querySelectorAll('input[name=\"type\"]').forEach(r => r.addEventListener('change', filterCategories));
filterCategories(); // Run on page load
</script>
";
require_once __DIR__ . '/../includes/footer.php';
?>
