<?php
echo "PHP Version: " . PHP_VERSION . "<br>";

echo "Architecture: " . (PHP_INT_SIZE * 8) . "-bit<br>";

echo "Thread Safety: " . (PHP_ZTS ? "Thread Safe" : "Non Thread Safe") . "<br>";

echo "OCI8: ";
echo extension_loaded('oci8') ? "Available" : "Not Available";
?>