
<?php
require_once __DIR__ . '/config.php';

function executeOracleQuery($conn, $sql, $bindings = [], $mode = OCI_COMMIT_ON_SUCCESS) {
    $stmt = oci_parse($conn, $sql);

    if (!$stmt) {
        $error = oci_error($conn);
        throw new Exception($error['message']);
    }

    foreach ($bindings as $key => &$value) {
        oci_bind_by_name($stmt, $key, $value);
    }

    if (!oci_execute($stmt, $mode)) {
        $error = oci_error($stmt);
        oci_free_statement($stmt);
        throw new Exception($error['message']);
    }

    return $stmt;
}

function conditionMet($conn, $rule) {
    $type = $rule['CONDITION_TYPE'];
    $value = $rule['CONDITION_VALUE'];

    if ($type === 'TIME') {
        return strtotime(date('Y-m-d')) >= strtotime($value);
    }

    if ($type === 'BALANCE_ABOVE') {
        $stmt = executeOracleQuery(
            $conn,
            "SELECT balance FROM accounts WHERE account_id = :id",
            [':id' => $rule['FROM_ACCOUNT']]
        );

        $account = oci_fetch_assoc($stmt);
        oci_free_statement($stmt);

        return $account &&
            floatval($account['BALANCE']) >= floatval($value);
    }

    return false;
}

function writeLog($conn, $rule, $action, $message) {
    executeOracleQuery(
        $conn,
        "INSERT INTO transaction_logs
        (rule_id, from_account, to_account, amount,
         execution_status, message, executed_at)
        VALUES
        (:rule_id, :from_account, :to_account, :amount,
         :action, :message, SYSTIMESTAMP)",
        [
            ':rule_id' => $rule['RULE_ID'],
            ':from_account' => $rule['FROM_ACCOUNT'],
            ':to_account' => $rule['TO_ACCOUNT'],
            ':amount' => $rule['AMOUNT'],
            ':action' => $action,
            ':message' => $message
        ]
    );
}

function executeRule($conn, $rule) {
    $ruleId = $rule['RULE_ID'];
    $from = $rule['FROM_ACCOUNT'];
    $to = $rule['TO_ACCOUNT'];
    $amount = floatval($rule['AMOUNT']);

    try {
        // Start transaction by disabling auto-commit.
        $stmt = executeOracleQuery(
            $conn,
            "SELECT status FROM conditional_rules
             WHERE rule_id = :id FOR UPDATE",
            [':id' => $ruleId],
            OCI_NO_AUTO_COMMIT
        );

        $currentRule = oci_fetch_assoc($stmt);
        oci_free_statement($stmt);

        if (!$currentRule || $currentRule['STATUS'] !== 'PENDING') {
            oci_rollback($conn);
            return "ALREADY PROCESSED";
        }

        // Lock sender account.
        $stmt = executeOracleQuery(
            $conn,
            "SELECT balance FROM accounts
             WHERE account_id = :id FOR UPDATE",
            [':id' => $from],
            OCI_NO_AUTO_COMMIT
        );

        $sender = oci_fetch_assoc($stmt);
        oci_free_statement($stmt);

        if (!$sender || floatval($sender['BALANCE']) < $amount) {
            executeOracleQuery(
                $conn,
                "UPDATE conditional_rules
                 SET status = 'CANCELLED'
                 WHERE rule_id = :id",
                [':id' => $ruleId],
                OCI_NO_AUTO_COMMIT
            );

            writeLog($conn, $rule, 'CANCELLED', 'Insufficient balance');

            oci_commit($conn);
            return "CANCELLED (no funds)";
        }

        // Deduct amount from sender.
        executeOracleQuery(
            $conn,
            "UPDATE accounts
             SET balance = balance - :amount
             WHERE account_id = :id",
            [':amount' => $amount, ':id' => $from],
            OCI_NO_AUTO_COMMIT
        );

        // Add amount to receiver.
        executeOracleQuery(
            $conn,
            "UPDATE accounts
             SET balance = balance + :amount
             WHERE account_id = :id",
            [':amount' => $amount, ':id' => $to],
            OCI_NO_AUTO_COMMIT
        );

        // Update rule status.
        executeOracleQuery(
            $conn,
            "UPDATE conditional_rules
             SET status = 'EXECUTED'
             WHERE rule_id = :id",
            [':id' => $ruleId],
            OCI_NO_AUTO_COMMIT
        );

        writeLog(
            $conn,
            $rule,
            'EXECUTED',
            "Transferred $amount from $from to $to"
        );

        oci_commit($conn);

        return "EXECUTED";

    } catch (Throwable $e) {
        oci_rollback($conn);

        return "FAILED: " . $e->getMessage();
    }
}

function runEngine($conn) {
    $result = executeOracleQuery(
        $conn,
        "SELECT r.*,
         CASE
            WHEN r.deadline IS NOT NULL
                 AND r.deadline < SYSTIMESTAMP
            THEN 1
            ELSE 0
         END AS DEADLINE_PASSED
         FROM conditional_rules r
         WHERE r.status = 'PENDING'
         ORDER BY r.rule_id"
    );

    $summary = [];

    while ($rule = oci_fetch_assoc($result)) {

        if ($rule['DEADLINE_PASSED'] == 1) {
            try {
                executeOracleQuery(
                    $conn,
                    "UPDATE conditional_rules
                     SET status = 'CANCELLED'
                     WHERE rule_id = :id AND status = 'PENDING'",
                    [':id' => $rule['RULE_ID']]
                );

                writeLog($conn, $rule, 'CANCELLED', 'Deadline passed');

                $summary[] = "Rule #{$rule['RULE_ID']}: CANCELLED (deadline passed)";

            } catch (Throwable $e) {
                $summary[] = "Rule #{$rule['RULE_ID']}: FAILED - " . $e->getMessage();
            }

            continue;
        }

        try {
            if (conditionMet($conn, $rule)) {
                $summary[] = "Rule #{$rule['RULE_ID']}: " .
                    executeRule($conn, $rule);
            } else {
                $summary[] = "Rule #{$rule['RULE_ID']}: waiting (condition not met)";
            }
        } catch (Throwable $e) {
            $summary[] = "Rule #{$rule['RULE_ID']}: FAILED - " . $e->getMessage();
        }
    }

    oci_free_statement($result);

    return $summary;
}
?>
