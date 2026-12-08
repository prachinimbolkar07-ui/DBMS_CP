
<?php
require_once 'config.php';

$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $balance = floatval($_POST['balance'] ?? 0);

    if (empty($name)) {
        $msg = "<div class='alert alert-danger'>Naam likhna zaroori hai!</div>";
    }
    elseif ($balance < 0) {
        $msg = "<div class='alert alert-danger'>Balance negative nahi ho sakta.</div>";
    }
    else {

        $stmt = oci_parse(
            $conn,
            "INSERT INTO accounts (account_name, balance)
             VALUES (:name, :balance)"
        );

        oci_bind_by_name($stmt, ':name', $name);
        oci_bind_by_name($stmt, ':balance', $balance);

        if (oci_execute($stmt, OCI_COMMIT_ON_SUCCESS)) {

            $msg = "<div class='alert alert-success'>Account has successfully created!</div>";

        } else {

            $error = oci_error($stmt);

            $msg = "<div class='alert alert-danger'>Error: "
                 . htmlspecialchars($error['message'])
                 . "</div>";
        }

        oci_free_statement($stmt);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Add Account</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    font-family: sans-serif;
    background: #f4f7f6;
}
</style>

</head>

<body class="d-flex align-items-center min-vh-100">

<div class="container" style="max-width: 500px;">

    <div class="card shadow-lg border-0 rounded-4">

        <div class="card-header bg-info text-white text-center py-3 rounded-top-4">
            <h4 class="mb-0">Add New Account</h4>
        </div>

        <div class="card-body p-4">

            <?= $msg ?>

            <form method="post">

                <div class="mb-3">
                    <label class="form-label text-muted fw-bold">
                        Account Holder Name
                    </label>

                    <input
                        type="text"
                        name="name"
                        class="form-control form-control-lg"
                        placeholder="e.g. Rahul"
                        required
                    >
                </div>

                <div class="mb-4">
                    <label class="form-label text-muted fw-bold">
                        Starting Balance (₹)
                    </label>

                    <input
                        type="number"
                        step="0.01"
                        name="balance"
                        class="form-control form-control-lg"
                        value="1000.00"
                        min="0"
                        required
                    >
                </div>

                <div class="d-grid gap-2">

                    <button
                        type="submit"
                        class="btn btn-info btn-lg text-white fw-bold shadow"
                    >
                        Create Account
                    </button>

                    <a href="index.php" class="btn btn-light">
                        ← Back to Dashboard
                    </a>

                </div>

            </form>

        </div>
    </div>
</div>

</body>
</html>
