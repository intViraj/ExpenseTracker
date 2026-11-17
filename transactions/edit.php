<?php
/**
 * transactions/edit.php
 * ------------------------------------------------------------------
 * Edit an existing transaction.
 * Verifies that the transaction belongs to the logged-in user.
 * ------------------------------------------------------------------
 */
$pageTitle = 'Edit Transaction';
require_once __DIR__ . '/../includes/header.php';

$userId     = getCurrentUserId();
$pdo        = getDBConnection();
$categories = getCategories();
$txId       = (int)($_GET['id'] ?? 0);

if (!$txId) {
    setFlash('danger', 'Invalid transaction.');
    header('Location: view.php'); exit;
}

// Fetch transaction — also check ownership (user_id = ?)
$stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = ? AND user_id = ?");
$stmt->execute([$txId, $userId]);
$tx = $stmt->fetch();

if (!$tx) {
    setFlash('danger', 'Transaction not found or access denied.');
    header('Location: view.php'); exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please refresh and try again.';
    } else {
        $title       = cleanInput($_POST['title']            ?? '');
        $amount      = cleanInput($_POST['amount']           ?? '');
        $type        = cleanInput($_POST['type']             ?? '');
        $category    = cleanInput($_POST['category']         ?? '');
        $date        = cleanInput($_POST['transaction_date'] ?? '');
        $description = cleanInput($_POST['description']      ?? '');

        if (empty($title))                        $errors[] = 'Title is required.';
        if (!is_numeric($amount) || $amount <= 0) $errors[] = 'Enter a valid positive amount.';
        if (!in_array($type, ['income','expense'])) $errors[] = 'Select a valid type.';
        if (empty($category))                     $errors[] = 'Category is required.';
        if (empty($date) || !strtotime($date))    $errors[] = 'Enter a valid date.';

        if (empty($errors)) {
            $validCats = $categories[$type] ?? [];
            if (!in_array($category, $validCats)) $errors[] = 'Invalid category for selected type.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("
                UPDATE transactions
                SET title = ?, amount = ?, type = ?, category = ?,
                    transaction_date = ?, description = ?
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([
                $title, (float)$amount, $type, $category,
                $date, $description ?: null,
                $txId, $userId
            ]);

            setFlash('success', 'Transaction updated successfully!');
            header('Location: view.php'); exit;
        }

        // Repopulate form with submitted values on error
        $tx = array_merge($tx, [
            'title' => $title, 'amount' => $amount, 'type' => $type,
            'category' => $category, 'transaction_date' => $date, 'description' => $description,
        ]);
    }
}

$allCats = array_merge($categories['expense'], $categories['income']);
?>

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<div class="main-content flex-grow-1 p-3 p-md-4">

    <div class="d-flex align-items-center mb-4">
        <a href="view.php" class="btn btn-sm btn-outline-secondary me-3">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h4 class="fw-bold mb-0">Edit Transaction</h4>
            <p class="text-muted small mb-0">Update transaction details</p>
        </div>
    </div>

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
                               <?= $tx['type'] === 'expense' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-danger px-4" for="typeExpense">
                            <i class="bi bi-arrow-down-circle me-1"></i> Expense
                        </label>
                        <input type="radio" class="btn-check" name="type" id="typeIncome" value="income"
                               <?= $tx['type'] === 'income' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-success px-4" for="typeIncome">
                            <i class="bi bi-arrow-up-circle me-1"></i> Income
                        </label>
                    </div>
                </div>

                <div class="row g-3">

                    <div class="col-12 col-md-6">
                        <label for="title" class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title" class="form-control"
                               value="<?= sanitize($tx['title']) ?>" required maxlength="150">
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="amount" class="form-label fw-semibold">Amount (₹) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">₹</span>
                            <input type="number" id="amount" name="amount" class="form-control"
                                   step="0.01" min="0.01"
                                   value="<?= sanitize($tx['amount']) ?>" required>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="category" class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                        <select id="category" name="category" class="form-select" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach ($allCats as $cat): ?>
                                <option value="<?= sanitize($cat) ?>"
                                    data-type="<?= in_array($cat, $categories['income']) ? 'income' : 'expense' ?>"
                                    <?= $tx['category'] === $cat ? 'selected' : '' ?>>
                                    <?= sanitize($cat) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="transaction_date" class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                        <input type="date" id="transaction_date" name="transaction_date" class="form-control"
                               value="<?= sanitize($tx['transaction_date']) ?>" required>
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label fw-semibold">Description <span class="text-muted small">(optional)</span></label>
                        <textarea id="description" name="description" class="form-control" rows="3"><?= sanitize($tx['description'] ?? '') ?></textarea>
                    </div>

                    <div class="col-12 d-flex gap-2 mt-2">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check-circle me-1"></i> Update Transaction
                        </button>
                        <a href="view.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>

                </div>
            </form>
        </div>
    </div>

</div>

<?php
$extraScripts = "
<script>
function filterCategories() {
    const type   = document.querySelector('input[name=\"type\"]:checked')?.value || 'expense';
    const select = document.getElementById('category');
    const opts   = select.querySelectorAll('option[data-type]');
    opts.forEach(opt => {
        opt.style.display = opt.dataset.type === type ? '' : 'none';
    });
    const current = select.options[select.selectedIndex];
    if (current && current.dataset.type && current.dataset.type !== type) {
        select.value = '';
    }
}
document.querySelectorAll('input[name=\"type\"]').forEach(r => r.addEventListener('change', filterCategories));
filterCategories();
</script>
";
require_once __DIR__ . '/../includes/footer.php';
?>
