
<?php
$DB_HOST = "localhost";
$DB_PORT = "1521";
$DB_SERVICE = "FREEPDB1";
$DB_USER = "TRUSTFLOW";
$DB_PASS = "TfProject#2026";

$connection_string = "(DESCRIPTION =
    (ADDRESS = (PROTOCOL = TCP)(HOST = $DB_HOST)(PORT = $DB_PORT))
    (CONNECT_DATA = (SERVICE_NAME = $DB_SERVICE))
)";

$conn = oci_connect(
    $DB_USER,
    $DB_PASS,
    $connection_string,
    "AL32UTF8"
);

if (!$conn) {
    $error = oci_error();
    die("Oracle DB connection failed: " . $error['message']);
}
?>
