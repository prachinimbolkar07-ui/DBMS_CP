
<?php
require_once 'config.php';
require_once 'engine.php';

// Execute the engine
$results = runEngine($conn);

// Calculate execution statistics
$total = count($results);
$executed = 0;
$waiting = 0;
$cancelled = 0;
$failed = 0;

$details = [];

foreach ($results as $result) {

    $ruleId = 'N/A';
    $message = $result;
    $status = 'UNKNOWN';

    if (preg_match('/^Rule #(\d+):\s*(.*)$/', $result, $matches)) {
        $ruleId = $matches[1];
        $message = $matches[2];
    }

    if (strpos($message, 'CANCELLED') === 0) {
        $status = 'CANCELLED';
        $cancelled++;
    }
    elseif (strpos($message, 'EXECUTED') === 0) {
        $status = 'EXECUTED';
        $executed++;
    }
    elseif (strpos($message, 'waiting') === 0) {
        $status = 'WAITING';
        $waiting++;
    }
    elseif (strpos($message, 'FAILED') === 0) {
        $status = 'FAILED';
        $failed++;
    }

    $details[] = [
        'id' => $ruleId,
        'message' => $message,
        'status' => $status
    ];
}

$hasResults = $total > 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Engine Execution Report | TrustFlow</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 35px 20px;
            background: #f4f7fc;
            font-family: 'Inter', sans-serif;
            color: #172b4d;
        }

        .container {
            max-width: 1050px;
            margin: auto;
        }

        .top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        h1 {
            margin: 0 0 7px;
            font-size: 28px;
            font-weight: 800;
        }

        .subtitle {
            color: #718096;
            font-size: 13px;
        }

        .status {
            padding: 8px 14px;
            border-radius: 20px;
            background: #e5f7ed;
            color: #16834a;
            font-size: 12px;
            font-weight: 700;
        }

        .message {
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 22px;
            background: #e8f1ff;
            color: #2454a6;
            border: 1px solid #d5e5ff;
        }

        .message h3 {
            margin: 0 0 7px;
            font-size: 15px;
        }

        .message p {
            margin: 0;
            font-size: 13px;
            line-height: 1.6;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat {
            background: white;
            padding: 22px;
            border-radius: 13px;
            border: 1px solid #e7edf5;
            box-shadow: 0 3px 12px rgba(20, 48, 100, .04);
        }

        .stat .number {
            font-size: 27px;
            font-weight: 800;
            margin-bottom: 7px;
        }

        .stat .label {
            font-size: 12px;
            color: #718096;
            font-weight: 600;
        }

        .green { color: #169b62; }
        .orange { color: #d58a19; }
        .red { color: #dc4b4b; }
        .blue { color: #2864d8; }

        .panel {
            background: white;
            border: 1px solid #e7edf5;
            border-radius: 13px;
            padding: 23px;
            margin-bottom: 22px;
            box-shadow: 0 3px 12px rgba(20, 48, 100, .04);
        }

        .panel h2 {
            font-size: 17px;
            margin: 0 0 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        th {
            text-align: left;
            color: #718096;
            background: #f8faff;
            padding: 13px;
            font-size: 11px;
            text-transform: uppercase;
        }

        td {
            padding: 15px 13px;
            border-bottom: 1px solid #edf1f7;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
        }

        .executed {
            background: #e5f7ed;
            color: #16834a;
        }

        .waiting {
            background: #fff5df;
            color: #b77913;
        }

        .cancelled, .failed {
            background: #ffe9e9;
            color: #cf3939;
        }

        .empty {
            text-align: center;
            padding: 35px 15px;
            color: #718096;
        }

        .empty .icon {
            font-size: 35px;
            margin-bottom: 12px;
        }

        .empty h3 {
            color: #263c5a;
            font-size: 17px;
            margin: 0 0 8px;
        }

        .empty p {
            font-size: 13px;
            line-height: 1.6;
        }

        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 22px;
        }

        .btn {
            display: inline-block;
            text-decoration: none;
            padding: 12px 18px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
        }

        .primary {
            background: #2864d8;
            color: white;
        }

        .secondary {
            background: white;
            color: #34445f;
            border: 1px solid #dce3ed;
        }

        @media(max-width: 750px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .panel {
                overflow-x: auto;
            }

            table {
                min-width: 600px;
            }
        }

        @media(max-width: 400px) {
            .stats {
                grid-template-columns: 1fr;
            }
        }

    </style>
</head>

<body>

<div class="container">

    <!-- PAGE HEADER -->
    <div class="top">

        <div>
            <h1>Engine Execution Report</h1>

            <div class="subtitle">
                TrustFlow | Conditional Transaction Engine
            </div>
        </div>

        <span class="status">
            ✓ Execution Completed
        </span>

    </div>

    <!-- EXECUTION MESSAGE -->
    <div class="message">

        <?php if ($hasResults): ?>

            <h3>Engine execution completed successfully</h3>

            <p>
                The engine checked <?= $total ?> pending rule(s).
                The results are displayed below.
            </p>

        <?php else: ?>

            <h3>No Pending Rules Found</h3>

            <p>
                There are currently no pending rules available for execution.
                All rules may already have been executed, cancelled,
                or there may be no rules created yet.
            </p>

        <?php endif; ?>

    </div>

    <!-- STATISTICS -->
    <div class="stats">

        <div class="stat">
            <div class="number blue"><?= $total ?></div>
            <div class="label">Rules Checked</div>
        </div>

        <div class="stat">
            <div class="number green"><?= $executed ?></div>
            <div class="label">Executed</div>
        </div>

        <div class="stat">
            <div class="number orange"><?= $waiting ?></div>
            <div class="label">Waiting</div>
        </div>

        <div class="stat">
            <div class="number red"><?= $cancelled ?></div>
            <div class="label">Cancelled</div>
        </div>

    </div>

    <!-- FAILED COUNT -->
    <?php if ($failed > 0): ?>
        <div class="panel">
            <strong class="red">
                Failed executions: <?= $failed ?>
            </strong>
        </div>
    <?php endif; ?>

    <!-- EXECUTION DETAILS -->
    <div class="panel">

        <h2>Rule Execution Details</h2>

        <?php if ($hasResults): ?>

            <table>

                <thead>
                    <tr>
                        <th>Rule ID</th>
                        <th>Execution Result</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($details as $item): ?>

                        <tr>

                            <td>
                                #<?= htmlspecialchars($item['id']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($item['message']) ?>
                            </td>

                            <td>
                                <span class="badge <?= strtolower($item['status']) ?>">
                                    <?= htmlspecialchars($item['status']) ?>
                                </span>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="empty">

                <div class="icon">✓</div>

                <h3>Everything is up to date!</h3>

                <p>
                    No pending transactions need processing right now.
                    Create a new conditional rule to start another execution.
                </p>

            </div>

        <?php endif; ?>

    </div>

    <!-- ACTIONS -->
    <div class="actions">

        <a href="dashboard.php" class="btn primary">
            ← Back to Dashboard
        </a>

        <a href="create_rule.php" class="btn secondary">
            + Create New Rule
        </a>

    </div>

    <p class="subtitle" style="margin-top:25px;">
        Execution requested on <?= date('d M Y, h:i A') ?>
    </p>

</div>

</body>
</html>
