
<?php
require_once 'config.php';

// Get account ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: dashboard.php?msg=invalid");
    exit;
}

$id = (int) $_GET['id'];

// Fetch account details
$stmt = oci_parse(
    $conn,
    'SELECT
        account_id AS "id",
        account_name AS "name",
        balance AS "balance"
     FROM accounts
     WHERE account_id = :id'
);

oci_bind_by_name($stmt, ':id', $id);
oci_execute($stmt);

$account = oci_fetch_assoc($stmt);
oci_free_statement($stmt);

if (!$account) {
    header("Location: dashboard.php?msg=notfound");
    exit;
}

// Fetch rule statistics
$stmt = oci_parse(
    $conn,
    "SELECT
        COUNT(*) AS total,
        NVL(SUM(CASE WHEN status = 'EXECUTED' THEN 1 ELSE 0 END), 0) AS executed,
        NVL(SUM(CASE WHEN status = 'PENDING' THEN 1 ELSE 0 END), 0) AS pending,
        NVL(SUM(CASE WHEN status = 'CANCELLED' THEN 1 ELSE 0 END), 0) AS cancelled
     FROM conditional_rules
     WHERE from_account = :id1 OR to_account = :id2"
);

oci_bind_by_name($stmt, ':id1', $id);
oci_bind_by_name($stmt, ':id2', $id);
oci_execute($stmt);

$stats = oci_fetch_assoc($stmt);
oci_free_statement($stmt);

// Fetch associated rules
$stmt = oci_parse(
    $conn,
    'SELECT
        r.rule_id AS "id",
        r.from_account AS "from_account",
        r.to_account AS "to_account",
        r.amount AS "amount",
        r.condition_type AS "condition_type",
        r.condition_value AS "condition_value",
        r.status AS "status",
        sender.account_name AS "sender_name",
        receiver.account_name AS "receiver_name"
     FROM conditional_rules r
     JOIN accounts sender
        ON r.from_account = sender.account_id
     JOIN accounts receiver
        ON r.to_account = receiver.account_id
     WHERE r.from_account = :id1 OR r.to_account = :id2
     ORDER BY r.rule_id DESC'
);

oci_bind_by_name($stmt, ':id1', $id);
oci_bind_by_name($stmt, ':id2', $id);
oci_execute($stmt);

$rules = [];

while ($row = oci_fetch_assoc($stmt)) {
    $rules[] = $row;
}

oci_free_statement($stmt);

// Fetch logs for associated rules
$stmt = oci_parse(
    $conn,
    'SELECT
        l.rule_id AS "rule_id",
        TO_CHAR(l.executed_at, \'DD-MON-YYYY HH24:MI:SS\') AS "time",
        l.execution_status AS "action",
        l.message AS "message"
     FROM transaction_logs l
     JOIN conditional_rules r
        ON l.rule_id = r.rule_id
     WHERE r.from_account = :id1 OR r.to_account = :id2
     ORDER BY l.log_id DESC
     FETCH FIRST 20 ROWS ONLY'
);

oci_bind_by_name($stmt, ':id1', $id);
oci_bind_by_name($stmt, ':id2', $id);
oci_execute($stmt);

$logs = [];

while ($row = oci_fetch_assoc($stmt)) {
    $logs[] = $row;
}

oci_free_statement($stmt);

$title = 'Account Details';
include 'header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Account Details</h1>
        <p class="text-muted mb-0">View account information and transaction activity.</p>
    </div>

    <a href="dashboard.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back to Dashboard
    </a>
</div>

<?php if (isset($_GET['updated']) && $_GET['updated'] == '1'): ?>
    <div class="alert alert-success">
        Account updated successfully!
    </div>
<?php endif; ?>

<!-- ACCOUNT INFORMATION -->
<div class="panel mb-4">

    <div class="d-flex align-items-center gap-3 mb-3">

        <div class="avatar">
            <?= htmlspecialchars(strtoupper(substr($account['name'], 0, 1))) ?>
        </div>

        <div>
            <h2 class="mb-1">
                <?= htmlspecialchars($account['name']) ?>
            </h2>

            <span class="text-muted">
                Account ID: #<?= (int) $account['id'] ?>
            </span>
        </div>

        <span class="badge bg-success ms-auto">Active</span>

    </div>

    <hr>

    <div class="row g-3">

        <div class="col-md-6">
            <div class="p-3 rounded border">
                <div class="text-muted small">Current Balance</div>

                <h3 class="mt-2 mb-0">
                    ₹<?= number_format((float) $account['balance'], 2) ?>
                </h3>
            </div>
        </div>

        <div class="col-md-6">
            <div class="p-3 rounded border">
                <div class="text-muted small">Total Rules Involved</div>

                <h3 class="mt-2 mb-0">
                    <?= (int) $stats['TOTAL'] ?>
                </h3>
            </div>
        </div>

    </div>

</div>

<!-- RULE STATISTICS -->
<div class="row g-3 mb-4">

    <div class="col-6 col-lg-4">
        <div class="stat s-e">
            <div class="ic"><i class="bi bi-check-circle"></i></div>
            <div>
                <div class="n"><?= (int) $stats['EXECUTED'] ?></div>
                <div class="l">Executed Rules</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-4">
        <div class="stat s-p">
            <div class="ic"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="n"><?= (int) $stats['PENDING'] ?></div>
                <div class="l">Pending Rules</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-4">
        <div class="stat s-c">
            <div class="ic"><i class="bi bi-x-circle"></i></div>
            <div>
                <div class="n"><?= (int) $stats['CANCELLED'] ?></div>
                <div class="l">Cancelled Rules</div>
            </div>
        </div>
    </div>

</div>

<!-- ASSOCIATED RULES -->
<div class="panel mb-4">

    <h2>Associated Transaction Rules</h2>

    <div class="table-responsive">

        <table class="table table-hover align-middle">

            <thead>
                <tr>
                    <th>Rule ID</th>
                    <th>From</th>
                    <th>To</th>
                    <th>Amount</th>
                    <th>Condition</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($rules) > 0): ?>

                <?php foreach ($rules as $rule): ?>

                    <tr>
                        <td>#<?= (int) $rule['id'] ?></td>

                        <td><?= htmlspecialchars($rule['sender_name']) ?></td>

                        <td><?= htmlspecialchars($rule['receiver_name']) ?></td>

                        <td>
                            ₹<?= number_format((float) $rule['amount'], 2) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($rule['condition_type']) ?>
                            (<?= htmlspecialchars((string) $rule['condition_value']) ?>)
                        </td>

                        <td>
                            <span class="chip status-<?= htmlspecialchars($rule['status']) ?>">
                                <?= htmlspecialchars($rule['status']) ?>
                            </span>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6" class="text-center text-muted py-4">
                        No transaction rules are associated with this account.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<!-- ACCOUNT ACTIVITY LOGS -->
<div class="panel">

    <h2>Account Activity Logs</h2>

    <div class="table-responsive">

        <table class="table table-hover align-middle">

            <thead>
                <tr>
                    <th>Time</th>
                    <th>Rule ID</th>
                    <th>Action</th>
                    <th>Message</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($logs) > 0): ?>

                <?php foreach ($logs as $log): ?>

                    <tr>
                        <td><?= htmlspecialchars($log['time']) ?></td>

                        <td>#<?= (int) $log['rule_id'] ?></td>

                        <td><?= htmlspecialchars($log['action']) ?></td>

                        <td><?= htmlspecialchars($log['message']) ?></td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="4" class="text-center text-muted py-4">
                        No activity logs available for this account.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php include 'footer.php'; ?>
