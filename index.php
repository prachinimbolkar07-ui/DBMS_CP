
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>TrustFlow | Conditional Transaction Engine</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <link href="assets/style.css" rel="stylesheet">
</head>

<body class="land">

<section class="l-top">

    <!-- NAVIGATION BAR -->
    <header class="l-nav">

        <span class="b">
            <span class="logo">TF</span>
            TrustFlow
        </span>

        <a class="l-link" href="dashboard.php">
            Open Dashboard
            <i class="bi bi-arrow-up-right"></i>
        </a>

    </header>


    <!-- HERO SECTION -->
    <div class="l-hero">

        <div class="hero-content">

            <span class="pill">
                <i class="bi bi-shield-check"></i>
                SMART CONDITIONAL TRANSACTIONS
            </span>

            <h1>
                TrustFlow
            </h1>

            <h2>
                Conditional Transaction Engine
            </h2>

            <p>
                Automate your financial transactions with intelligent
                conditions, secure execution and reliable transaction
                management. Create rules once and let TrustFlow handle
                the execution.
            </p>

            <a href="dashboard.php" class="l-btn">
                Get Started
                <i class="bi bi-arrow-right"></i>
            </a>

            <div style="margin-top:25px;color:#c9ddff;font-size:12px;">
                <i class="bi bi-shield-lock-fill"></i>
                Secure • Reliable • Automated
            </div>

        </div>


        <!-- TRANSACTION PREVIEW -->
        <div class="l-demo">

            <div class="d-card">

                <small>
                    <i class="bi bi-lightning-charge-fill"></i>
                    AUTOMATED TRANSACTION
                </small>

                <div class="r">
                    IF <b>Condition is satisfied</b>
                    <br>
                    THEN transfer <b>₹500</b>
                </div>

                <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">

                    <span class="avatar">A</span>
                    <b>Alice</b>

                    <i class="bi bi-arrow-right" style="color:#2563eb;"></i>

                    <span class="avatar">B</span>
                    <b>Bob</b>

                    <span class="chip status-EXECUTED">
                        EXECUTED
                    </span>

                </div>

            </div>


            <div class="d-card">

                <small>
                    <i class="bi bi-shield-check"></i>
                    DOUBLE SPENDING PROTECTION
                </small>

                <div class="r">
                    Smart balance verification
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;margin:12px 0;">

                    <span>Rule A</span>

                    <span class="chip status-EXECUTED">
                        EXECUTED
                    </span>

                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;">

                    <span>Rule B</span>

                    <span class="chip status-CANCELLED">
                        CANCELLED
                    </span>

                </div>

                <p style="font-size:11px;color:#718096;margin-top:15px;">
                    <i class="bi bi-info-circle"></i>
                    Transaction validation prevents overspending.
                </p>

            </div>

        </div>

    </div>

</section>


<!-- FEATURES SECTION -->

<section class="l-feats">

    <div>

        <i class="bi bi-shield-check"></i>

        <h3>Secure Transactions</h3>

        <p>
            Execute financial rules using database transactions
            to maintain data consistency and reliability.
        </p>

    </div>


    <div>

        <i class="bi bi-lightning-charge"></i>

        <h3>Smart Automation</h3>

        <p>
            Define transaction conditions and let the engine
            automatically check and execute eligible rules.
        </p>

    </div>


    <div>

        <i class="bi bi-journal-check"></i>

        <h3>Transaction Monitoring</h3>

        <p>
            Monitor execution results, account balances,
            transaction statuses and engine logs.
        </p>

    </div>

</section>


<!-- FOOTER -->

<footer style="
    background:#10234b;
    color:#c9d8f2;
    text-align:center;
    padding:25px 15px;
    font-size:12px;
">

    <div style="font-size:16px;font-weight:800;color:white;margin-bottom:8px;">
        <i class="bi bi-shield-lock-fill"></i>
        TrustFlow
    </div>

    Conditional Transaction Engine

    <p style="margin-top:12px;">
        © 2026 TrustFlow. All rights reserved.
    </p>

</footer>

</body>
</html>
