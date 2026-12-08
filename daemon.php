
<?php
require_once 'config.php';
require_once 'engine.php';

echo "Engine daemon is running. Press Ctrl+C to stop.\n";

while (true) {
    $results = runEngine($conn);

    foreach ($results as $line) {
        echo "[" . date('H:i:s') . "] $line\n";
    }

    sleep(5);
}
