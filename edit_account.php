
<?php
require_once 'config.php';

$error = '';
$success = '';

// Get account ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: dashboard.php?msg=invalid");
    exit;
}

$id = (int) $_GET['id'];

// Fetch account
$stmt = oci_parse(
    $conn,
    "SELECT * FROM accounts WHERE account_id = :id"
);

oci_bind_by_name($stmt, ':id', $id);
oci_execute($stmt);

$account = oci_fetch_assoc($stmt);
oci_free_statement($stmt);

if (!$account) {
    header("Location: dashboard.php?msg=notfound");
    exit;
}

// Update account when form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $balance = $_POST['balance'] ?? '';

    if ($name === '') {
        $error = "Account name cannot be empty.";
    } elseif (strlen($name) > 50) {
        $error = "Account name must not exceed 50 characters.";
    } elseif (!is_numeric($balance) || !is_finite((float)$balance) || (float)$balance < 0) {
        $error = "Please enter a valid non-negative balance.";
    } elseif (round((float)$balance, 2) != (float)$balance) {
        $error = "Balance can have maximum 2 decimal places.";
    } elseif ((float)$balance > 9999999999.99) {
        $error = "Balance exceeds the allowed limit.";
    } else {

        $balance = number_format((float)$balance, 2, '.', '');

        $stmt = oci_parse(
            $conn,
            "UPDATE accounts
             SET account_name = :name,
                 balance = :balance
             WHERE account_id = :id"
        );

        oci_bind_by_name($stmt, ':name', $name);
        oci_bind_by_name($stmt, ':balance', $balance);
        oci_bind_by_name($stmt, ':id', $id);

        if (oci_execute($stmt, OCI_COMMIT_ON_SUCCESS)) {

            oci_free_statement($stmt);

            header("Location: account_details.php?id=" . $id . "&updated=1");
            exit;

        } else {

            $error = "Unable to update account. Please try again.";
            oci_free_statement($stmt);
        }
    }

    // Keep entered values if validation fails
    $account['ACCOUNT_NAME'] = $name;
    $account['BALANCE'] = $balance;
}

$title = 'Edit Account';
include 'header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">

    <div>
        <h1 class="h3 mb-1">Edit Account</h1>
        <p class="text-muted mb-0">Update account information.</p>
    </div>

    <a href="account_details.php?id=<?= $id ?>"
       class="btn btn-outline-secondary">

        <i class="bi bi-arrow-left"></i> Back to Account

    </a>

</div>

<div class="panel">

    <h2>Account Information</h2>

    <p class="text-muted small">
        Account ID: #<?= $id ?>
    </p>

    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <form method="POST">

        <div class="mb-3">

            <label class="form-label">Account Name</label>

            <input
                type="text"
                name="name"
                class="form-control"
                maxlength="50"
                value="<?= htmlspecialchars($account['ACCOUNT_NAME']) ?>"
                required
            >

        </div>

        <div class="mb-3">

            <label class="form-label">Current Balance (₹)</label>

            <input
                type="number"
                name="balance"
                class="form-control"
                min="0"
                max="9999999999.99"
                step="0.01"
                value="<?= htmlspecialchars((string)$account['BALANCE']) ?>"
                required
            >

        </div>

        <div class="d-flex gap-2 flex-wrap">

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg"></i> Save Changes
            </button>

            <a href="account_details.php?id=<?= $id ?>"
               class="btn btn-outline-secondary">
                Cancel
            </a>

        </div>

    </form>

</div>

<?php include 'footer.php'; ?>
