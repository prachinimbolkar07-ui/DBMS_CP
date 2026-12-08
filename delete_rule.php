
<?php
require_once 'config.php';

if (isset($_GET['id']) && is_numeric($_GET['id'])) {

    $id = (int) $_GET['id'];

    // Start transaction
    oci_execute(oci_parse($conn, "SAVEPOINT delete_rule_start"), OCI_NO_AUTO_COMMIT);

    // Delete associated logs first
    $stmt = oci_parse(
        $conn,
        "DELETE FROM transaction_logs WHERE rule_id = :id"
    );

    oci_bind_by_name($stmt, ':id', $id);

    if (oci_execute($stmt, OCI_NO_AUTO_COMMIT)) {

        oci_free_statement($stmt);

        // Delete the rule
        $stmt = oci_parse(
            $conn,
            "DELETE FROM conditional_rules WHERE rule_id = :id"
        );

        oci_bind_by_name($stmt, ':id', $id);

        if (oci_execute($stmt, OCI_NO_AUTO_COMMIT)) {
            oci_free_statement($stmt);
            oci_commit($conn);

        } else {
            oci_free_statement($stmt);
            oci_rollback($conn);
        }

    } else {
        oci_free_statement($stmt);
        oci_rollback($conn);
    }
}

// Redirect to dashboard
header("Location: index.php");
exit;
?>
