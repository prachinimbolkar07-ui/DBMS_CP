=== SMART CONTRACT ENGINE - SETUP GUIDE ===
1. Start MySQL (and Apache if using htdocs) in XAMPP
2. Import schema:  C:\xampp\mysql\bin\mysql.exe -u root -e "source schema.sql"
3. Run:  php -S localhost:8000   (inside this cte folder)
   OR copy this folder to C:\xampp\htdocs\cte and open http://localhost/cte/index.php
DEFAULT ACCOUNTS: Alice 10000, Bob 5000, Carol 2000
If MySQL has a password, edit $DB_PASS in config.php
DAEMON (auto engine): php daemon.php  (runs the engine every 5 seconds)
