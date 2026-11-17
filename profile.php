<?php
/**
 * profile.php
 * ------------------------------------------------------------------
 * User profile: view and update name / password.
 * ------------------------------------------------------------------
 */
$pageTitle = 'My Profile';
require_once __DIR__ . '/includes/header.php';

$userId = getCurrentUserId();
$pdo    = getDBConnection();

// Fetch current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$nameErrors = $pwErrors = [];
$nameSuccess = $pwSuccess = '';

// ---- Update Name / Email ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $nameErrors[] = 'Invalid request.';
    } else {
        $newName  = cleanInput($_POST['name']  ?? '');
        $newEmail = cleanInput($_POST['email'] ?? '');

        if (strlen($newName) < 2)                     $nameErrors[] = 'Name must be at least 2 characters.';
        if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) $nameErrors[] = 'Enter a valid email.';

        // Check email not taken by another user
        if (empty($nameErrors)) {
            $ck = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $ck->execute([$newEmail, $userId]);
            if ($ck->fetch()) $nameErrors[] = 'Email is already in use by another account.';
        }

        if (empty($nameErrors)) {
            $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?")
                ->execute([$newName, $newEmail, $userId]);

            $_SESSION['user_name']  = $newName;
            $_SESSION['user_email'] = $newEmail;
            $user['name']  = $newName;
            $user['email'] = $newEmail;
            $nameSuccess   = 'Profile updated successfully!';
        }
    }
}

// ---- Change Password ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $pwErrors[] = 'Invalid request.';
    } else {
        $current = cleanInput($_POST['current_password'] ?? '');
        $newPw   = cleanInput($_POST['new_password']     ?? '');
        $confirm = cleanInput($_POST['confirm_password'] ?? '');

        if (!password_verify($current, $user['password'])) $pwErrors[] = 'Current password is incorrect.';
        if (strlen($newPw) < 6)                             $pwErrors[] = 'New password must be at least 6 characters.';
        if ($newPw !== $confirm)                             $pwErrors[] = 'New passwords do not match.';

        if (empty($pwErrors)) {
            $hash = password_hash($newPw, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
                ->execute([$hash, $userId]);
            $pwSuccess = 'Password changed successfully!';
        }
    }
}

// Transaction stats for display
$stats = getDashboardSummary($userId);
?>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-content flex-grow-1 p-3 p-md-4">

    <div class="mb-4">
        <h4 class="fw-bold mb-0">My Profile</h4>
        <p class="text-muted small mb-0">Manage your account details</p>
    </div>

    <?php displayFlash(); ?>

    <div class="row g-4">

        <!-- Profile Info Card -->
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm text-center">
                <div class="card-body py-4">
                    <div class="profile-avatar mx-auto mb-3">
                        <?= strtoupper(substr($user['name'], 0, 2)) ?>
                    </div>
                    <h5 class="fw-bold mb-1"><?= sanitize($user['name']) ?></h5>
                    <p class="text-muted small mb-3"><?= sanitize($user['email']) ?></p>
                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="fw-bold text-success"><?= formatCurrency((float)$stats['total_income']) ?></div>
                            <div class="small text-muted">Income</div>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold text-danger"><?= formatCurrency((float)$stats['total_expenses']) ?></div>
                            <div class="small text-muted">Spent</div>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold text-info"><?= (int)$stats['total_transactions'] ?></div>
                            <div class="small text-muted">Txns</div>
                        </div>
                    </div>
                    <div class="text-muted small mt-3">
                        Member since <?= date('M Y', strtotime($user['created_at'])) ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Forms Column -->
        <div class="col-12 col-md-8">

            <!-- Update Profile -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-0">
                    <h6 class="fw-bold mb-0"><i class="bi bi-person-gear me-2 text-primary"></i>Update Profile</h6>
                </div>
                <div class="card-body">
                    <?php if ($nameSuccess): ?>
                        <div class="alert alert-success py-2"><?= sanitize($nameSuccess) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($nameErrors)): ?>
                        <div class="alert alert-danger py-2">
                            <ul class="mb-0 ps-3"><?php foreach ($nameErrors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul>
                        </div>
                    <?php endif; ?>
                    <form method="POST" novalidate>
                        <?= csrfField() ?>
                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold">Full Name</label>
                                <input type="text" name="name" class="form-control"
                                       value="<?= sanitize($user['name']) ?>" required minlength="2">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold">Email</label>
                                <input type="email" name="email" class="form-control"
                                       value="<?= sanitize($user['email']) ?>" required>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    <i class="bi bi-save me-1"></i> Save Changes
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Change Password -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0">
                    <h6 class="fw-bold mb-0"><i class="bi bi-shield-lock me-2 text-warning"></i>Change Password</h6>
                </div>
                <div class="card-body">
                    <?php if ($pwSuccess): ?>
                        <div class="alert alert-success py-2"><?= sanitize($pwSuccess) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($pwErrors)): ?>
                        <div class="alert alert-danger py-2">
                            <ul class="mb-0 ps-3"><?php foreach ($pwErrors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul>
                        </div>
                    <?php endif; ?>
                    <form method="POST" novalidate>
                        <?= csrfField() ?>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-semibold">Current Password</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold">New Password</label>
                                <input type="password" name="new_password" class="form-control" required minlength="6">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="change_password" class="btn btn-warning text-white">
                                    <i class="bi bi-key me-1"></i> Change Password
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
