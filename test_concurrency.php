
<?php
require_once 'config.php';
require_once 'engine.php';

$results = [];
$balances = [];
$errorMessage = '';

try {

    // Setup Test: Reset Alice's balance
    $stmt = oci_parse(
        $conn,
        "UPDATE accounts SET balance = 1000 WHERE account_id = 1"
    );

    if (!oci_execute($stmt, OCI_NO_AUTO_COMMIT)) {
        $error = oci_error($stmt);
        throw new Exception($error['message']);
    }

    oci_free_statement($stmt);

    $today = date('Y-m-d');

    // Insert first rule: Alice to Bob
    $stmt = oci_parse(
        $conn,
        "INSERT INTO conditional_rules
        (from_account, to_account, amount, condition_type, condition_value, status)
        VALUES (1, 2, 800, 'TIME', :today, 'PENDING')
        RETURNING rule_id INTO :rule_id"
    );

    $ruleA = 0;

    oci_bind_by_name($stmt, ':today', $today);
    oci_bind_by_name($stmt, ':rule_id', $ruleA, 32);

    if (!oci_execute($stmt, OCI_NO_AUTO_COMMIT)) {
        $error = oci_error($stmt);
        throw new Exception($error['message']);
    }

    oci_free_statement($stmt);

    // Insert second rule: Alice to Carol
    $stmt = oci_parse(
        $conn,
        "INSERT INTO conditional_rules
        (from_account, to_account, amount, condition_type, condition_value, status)
        VALUES (1, 3, 800, 'TIME', :today, 'PENDING')
        RETURNING rule_id INTO :rule_id"
    );

    $ruleB = 0;

    oci_bind_by_name($stmt, ':today', $today);
    oci_bind_by_name($stmt, ':rule_id', $ruleB, 32);

    if (!oci_execute($stmt, OCI_NO_AUTO_COMMIT)) {
        $error = oci_error($stmt);
        throw new Exception($error['message']);
    }

    oci_free_statement($stmt);

    // Commit setup
    if (!oci_commit($conn)) {
        throw new Exception('Unable to commit test setup.');
    }

    // Run Engine
    $results = runEngine($conn);

    // Fetch Final Balances
    $stmt = oci_parse(
        $conn,
        "SELECT account_name, balance
         FROM accounts
         ORDER BY account_id"
    );

    if (!oci_execute($stmt)) {
        $error = oci_error($stmt);
        throw new Exception($error['message']);
    }

    while ($row = oci_fetch_assoc($stmt)) {
        $balances[] = $row;
    }

    oci_free_statement($stmt);

} catch (Throwable $e) {

    oci_rollback($conn);
    $errorMessage = $e->getMessage();

}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Concurrency Test Results</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>

<body class="bg-slate-50 text-slate-800 min-h-screen flex items-center justify-center p-6">

<div class="max-w-2xl w-full bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden">

    <div class="bg-indigo-600 p-6 text-white text-center">
        <h1 class="text-2xl font-bold">Concurrency Test Report</h1>
        <p class="text-indigo-200 text-sm mt-1">Double-Spend Prevention Verification</p>
    </div>

    <div class="p-8 space-y-6">

        <div class="bg-slate-50 p-4 rounded-xl border border-slate-200">
            <h3 class="font-bold text-slate-700 mb-2">
                Test Scenario
            </h3>
            <p class="text-sm text-slate-600">
                Alice's balance was reset to <strong>₹1,000</strong>.
                Two transactions of <strong>₹800</strong> each were triggered
                to Bob and Carol.
            </p>
        </div>

        <?php if ($errorMessage): ?>

            <div class="bg-red-50 border border-red-200 p-4 rounded-xl text-red-700">
                <strong>Error:</strong>
                <?= htmlspecialchars($errorMessage) ?>
            </div>

        <?php else: ?>

            <div>
                <h3 class="font-bold text-slate-700 mb-3">
                    Engine Execution Output
                </h3>

                <div class="bg-slate-900 rounded-xl p-4 font-mono text-sm text-green-400 space-y-2">
                    <?php foreach ($results as $line): ?>
                        <div>&gt; <?= htmlspecialchars($line) ?></div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div>
                <h3 class="font-bold text-slate-700 mb-3">
                    Final Account Balances
                </h3>

                <div class="grid grid-cols-3 gap-4">

                    <?php foreach ($balances as $b): ?>

                        <div class="bg-white border border-slate-200 p-4 rounded-xl text-center shadow-sm">

                            <div class="text-sm text-slate-500 font-medium">
                                <?= htmlspecialchars($b['ACCOUNT_NAME']) ?>
                            </div>

                            <div class="text-xl font-bold <?= $b['BALANCE'] < 0 ? 'text-red-600' : 'text-indigo-600' ?> mt-1">
                                ₹<?= number_format((float)$b['BALANCE'], 2) ?>
                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>
            </div>

            <div class="bg-green-50 border border-green-200 p-4 rounded-xl text-green-800 text-sm">
                <strong class="block mb-1">Test Execution Completed!</strong>
                Check the engine output and final balances to verify
                that double-spending was prevented.
            </div>

        <?php endif; ?>

        <div class="text-center pt-2">
            <a href="index.php"
               class="inline-block bg-slate-800 hover:bg-slate-900 text-white px-6 py-2.5 rounded-lg font-medium transition">
                ← Back to Dashboard
            </a>
        </div>

    </div>
</div>

</body>
</html>
