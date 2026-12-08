
<?php
require_once 'config.php';

$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $from = intval($_POST['from_account']);
    $to = intval($_POST['to_account']);
    $amount = floatval($_POST['amount']);
    $ctype = $_POST['condition_type'];
    $cvalue = trim($_POST['condition_value']);
    $deadline = !empty($_POST['deadline']) ? $_POST['deadline'] : null;

    if ($from === $to) {
        $msg = "<div class='alert alert-danger'>Sender and Receiver should be separate.</div>";
    }
    elseif ($amount <= 0) {
        $msg = "<div class='alert alert-danger'>Amount should be greater than 0.</div>";
    }
    elseif (!in_array($ctype, ['TIME', 'BALANCE_ABOVE'], true)) {
        $msg = "<div class='alert alert-danger'>Invalid condition type.</div>";
    }
    else {

        $stmt = oci_parse(
            $conn,
            "INSERT INTO conditional_rules
            (from_account, to_account, amount, condition_type,
             condition_value, deadline, status)
            VALUES
            (:from_account, :to_account, :amount, :condition_type,
             :condition_value, TO_TIMESTAMP(:deadline, 'YYYY-MM-DD'), 'PENDING')
            RETURNING rule_id INTO :new_id"
        );

        $newId = 0;

        oci_bind_by_name($stmt, ':from_account', $from);
        oci_bind_by_name($stmt, ':to_account', $to);
        oci_bind_by_name($stmt, ':amount', $amount);
        oci_bind_by_name($stmt, ':condition_type', $ctype);
        oci_bind_by_name($stmt, ':condition_value', $cvalue);
        oci_bind_by_name($stmt, ':deadline', $deadline);
        oci_bind_by_name($stmt, ':new_id', $newId, 32);

        if (oci_execute($stmt, OCI_COMMIT_ON_SUCCESS)) {

            $msg = "<div class='alert alert-success'>Rule #"
                 . intval($newId)
                 . " Created rule successfully!</div>";

        } else {

            $error = oci_error($stmt);

            $msg = "<div class='alert alert-danger'>Error: "
                 . htmlspecialchars($error['message'])
                 . "</div>";
        }

        oci_free_statement($stmt);
    }
}

// Fetch accounts from Oracle
$stmt = oci_parse(
    $conn,
    "SELECT account_id, account_name, balance
     FROM accounts
     ORDER BY account_id"
);

oci_execute($stmt);

$accounts = [];

while ($row = oci_fetch_assoc($stmt)) {
    $accounts[] = $row;
}

oci_free_statement($stmt);
?>

<!DOCTYPE html>
<html>
<head>
<title>Create Rule</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    font-family: sans-serif;
    background: #f4f7f6;
}
</style>

</head>

<body class="d-flex align-items-center min-vh-100">

<div class="container" style="max-width: 600px;">

    <div class="card shadow-lg border-0 rounded-4">

        <div class="card-header bg-primary text-white text-center py-3 rounded-top-4">
            <h4 class="mb-0">Create Smart Contract</h4>
        </div>

        <div class="card-body p-4">

            <?= $msg ?>

            <form method="post">

                <div class="row mb-3">

                    <div class="col-md-6">

                        <label class="form-label text-muted fw-bold">
                            From Account
                        </label>

                        <select name="from_account" class="form-select" required>

                            <?php foreach ($accounts as $a): ?>

                                <option value="<?= $a['ACCOUNT_ID'] ?>">
                                    <?= htmlspecialchars($a['ACCOUNT_NAME']) ?>
                                    (₹<?= number_format($a['BALANCE'], 2) ?>)
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-md-6">

                        <label class="form-label text-muted fw-bold">
                            To Account
                        </label>

                        <select name="to_account" class="form-select" required>

                            <?php foreach ($accounts as $a): ?>

                                <option value="<?= $a['ACCOUNT_ID'] ?>">
                                    <?= htmlspecialchars($a['ACCOUNT_NAME']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>

                <div class="mb-3">

                    <label class="form-label text-muted fw-bold">
                        Amount (₹)
                    </label>

                    <input
                        type="number"
                        step="0.01"
                        min="0.01"
                        name="amount"
                        class="form-control form-control-lg"
                        required
                    >

                </div>

                <div class="row mb-3">

                    <div class="col-md-6">

                        <label class="form-label text-muted fw-bold">
                            Condition Type
                        </label>

                        <select
                            name="condition_type"
                            id="ctype"
                            class="form-select"
                            onchange="updateHint()"
                        >

                            <option value="TIME">Time reached</option>
                            <option value="BALANCE_ABOVE">Balance Above</option>

                        </select>

                    </div>

                    <div class="col-md-6">

                        <label class="form-label text-muted fw-bold">
                            Condition Value
                        </label>

                        <input
                            type="text"
                            name="condition_value"
                            id="cvalue"
                            class="form-control"
                            placeholder="YYYY-MM-DD"
                            required
                        >

                    </div>

                </div>

                <div class="mb-4">

                    <label class="form-label text-muted fw-bold">
                        Deadline (Optional)
                    </label>

                    <input
                        type="date"
                        name="deadline"
                        class="form-control"
                    >

                </div>

                <div class="d-grid gap-2">

                    <button
                        type="submit"
                        class="btn btn-warning btn-lg fw-bold text-dark shadow"
                    >
                        Create Rule
                    </button>

                    <a href="index.php" class="btn btn-light">
                        ← Back to Dashboard
                    </a>

                </div>

            </form>

        </div>
    </div>
</div>

<script>
function updateHint() {

    const t = document.getElementById('ctype').value;
    const v = document.getElementById('cvalue');

    if (t === 'TIME') {
        v.placeholder = 'YYYY-MM-DD';
    } else {
        v.placeholder = '5000';
    }
}
</script>

</body>
</html>
