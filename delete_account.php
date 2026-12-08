
<?php
require_once 'config.php';

// Check whether account ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: dashboard.php?msg=invalid");
    exit;
}

$id = (int) $_GET['id'];

// Check whether account exists
$stmt = oci_parse(
    $conn,
    "SELECT account_id FROM accounts WHERE account_id = :id"
);

oci_bind_by_name($stmt, ':id', $id);
oci_execute($stmt);

$account = oci_fetch_assoc($stmt);
oci_free_statement($stmt);

if (!$account) {
    header("Location: dashboard.php?msg=notfound");
    exit;
}

// Check whether account is used in any rule
$stmt = oci_parse(
    $conn,
    "SELECT COUNT(*) AS total
     FROM conditional_rules
     WHERE from_account = :id1 OR to_account = :id2"
);

oci_bind_by_name($stmt, ':id1', $id);
oci_bind_by_name($stmt, ':id2', $id);
oci_execute($stmt);

$row = oci_fetch_assoc($stmt);
oci_free_statement($stmt);

// Do not delete accounts linked to rules
if ((int)$row['TOTAL'] > 0) {
    header("Location: dashboard.php?msg=linked");
    exit;
}

// Delete account
$stmt = oci_parse(
    $conn,
    "DELETE FROM accounts WHERE account_id = :id"
);

oci_bind_by_name($stmt, ':id', $id);

if (oci_execute($stmt, OCI_COMMIT_ON_SUCCESS) &&
    oci_num_rows($stmt) > 0) {

    oci_free_statement($stmt);
    header("Location: dashboard.php?msg=deleted");

} else {

    oci_free_statement($stmt);
    header("Location: dashboard.php?msg=error");
}

exit;
?>
