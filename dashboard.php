
<?php
require_once 'config.php';
require_once 'engine.php';

// Auto-run engine
$summary = runEngine($conn);
$ran = count(array_filter($summary, fn($l) => str_contains($l, 'EXECUTED')));

// Dashboard title
$title = 'Dashboard';
include 'header.php';

// Count rules by status
$cnt = ['PENDING' => 0, 'EXECUTED' => 0, 'CANCELLED' => 0];

$stmt = executeOracleQuery(
    $conn,
    "SELECT status, COUNT(*) AS total
     FROM conditional_rules
     GROUP BY status"
);

while ($x = oci_fetch_assoc($stmt)) {
    $cnt[$x['STATUS']] = (int)$x['TOTAL'];
}
oci_free_statement($stmt);

// Fetch accounts
$stmt = executeOracleQuery(
    $conn,
    "SELECT * FROM accounts ORDER BY account_id"
);

$accts = [];
while ($row = oci_fetch_assoc($stmt)) {
    $accts[] = $row;
}
oci_free_statement($stmt);

$tot = array_sum(array_column($accts, 'BALANCE'));

// Fetch rules with account names
$stmt = executeOracleQuery(
    $conn,
    "SELECT r.*,
            a1.account_name AS fn,
            a2.account_name AS tn
     FROM conditional_rules r
     JOIN accounts a1 ON r.from_account = a1.account_id
     JOIN accounts a2 ON r.to_account = a2.account_id
     ORDER BY r.rule_id DESC"
);

$rules = [];
while ($row = oci_fetch_assoc($stmt)) {
    $rules[] = $row;
}
oci_free_statement($stmt);

// Fetch latest 30 logs
$stmt = executeOracleQuery(
    $conn,
    "SELECT *
     FROM (
         SELECT *
         FROM transaction_logs
         ORDER BY log_id DESC
     )
     WHERE ROWNUM <= 30"
);

$logs = [];
while ($row = oci_fetch_assoc($stmt)) {
    $logs[] = $row;
}
oci_free_statement($stmt);
?>

<?php
if (isset($_GET['msg'])) {

    $messages = [
        'deleted'  => ['success', 'Account deleted successfully.'],
        'linked'   => ['warning', 'This account cannot be deleted because it is linked to existing transaction rules.'],
        'notfound' => ['danger', 'Account not found.'],
        'invalid'  => ['danger', 'Invalid account ID.'],
        'error'    => ['danger', 'Unable to delete account.']
    ];

    $msg = $_GET['msg'];

    if (isset($messages[$msg])) {
        [$type, $message] = $messages[$msg];

        echo '<div class="alert alert-' . $type . '">' .
             htmlspecialchars($message) .
             '</div>';
    }
}
?>

<!-- HERO SECTION -->
<div class="hero">
    <div>
        <h1>Rules that run themselves</h1>
        <p>
            Set a condition once. When it becomes true, the engine moves
            the money as one safe transaction: every step happens, or none do.
        </p>
    </div>

    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-light" href="create_rule.php">
            <i class="bi bi-plus-lg"></i> New rule
        </a>

        <a class="btn btn-outline-light" href="run_engine.php">
            <i class="bi bi-play-fill"></i> Run manually
        </a>

        <a class="btn btn-outline-light" href="add_account.php">
            <i class="bi bi-person-plus"></i> Add account
        </a>
    </div>
</div>

<!-- AUTO ENGINE STATUS -->
<div class="alert alert-success d-flex align-items-center gap-2">
    <i class="bi bi-arrow-repeat"></i>
    <div>
        <strong>Auto-engine is active.</strong>
        It runs every time this page loads or refreshes.
        <?= $ran ? " Just now: $ran rule(s) executed." : "" ?>
    </div>
</div>

<!-- STATISTICS -->
<div class="row g-3 mb-3">

    <div class="col-6 col-lg-3">
        <div class="stat">
            <div class="ic"><i class="bi bi-wallet2"></i></div>
            <div>
                <div class="n">₹<?= number_format($tot, 0) ?></div>
                <div class="l">Total money in system</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="stat s-p">
            <div class="ic"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="n"><?= $cnt['PENDING'] ?></div>
                <div class="l">Pending rules</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="stat s-e">
            <div class="ic"><i class="bi bi-check2-circle"></i></div>
            <div>
                <div class="n"><?= $cnt['EXECUTED'] ?></div>
                <div class="l">Executed</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="stat s-c">
            <div class="ic"><i class="bi bi-x-circle"></i></div>
            <div>
                <div class="n"><?= $cnt['CANCELLED'] ?></div>
                <div class="l">Cancelled</div>
            </div>
        </div>
    </div>

</div>

<!-- ACCOUNTS AND RULES -->
<div class="row">

    <!-- ACCOUNTS SECTION -->
    <div class="col-lg-4">
        <div class="panel">
            <h2>Accounts</h2>

            <?php foreach ($accts as $a):
                $p = $tot > 0 ? round($a['BALANCE'] / $tot * 100) : 0;
            ?>

            <div class="acct">

                <div class="avatar">
                    <?= htmlspecialchars(strtoupper(substr($a['ACCOUNT_NAME'], 0, 1))) ?>
                </div>

                <div class="account-info">
                    <div><?= htmlspecialchars($a['ACCOUNT_NAME']) ?></div>
                    <div class="bal">
                        ₹<?= number_format($a['BALANCE'], 2) ?>
                    </div>
                </div>

                <!-- THREE DOT MENU -->
                <div class="dropdown ms-auto">

                    <button class="account-menu-btn"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            aria-label="Account options">

                        <i class="bi bi-three-dots-vertical"></i>
                    </button>

                    <ul class="dropdown-menu dropdown-menu-end">

                        <li>
                            <button class="dropdown-item"
                                    type="button"
                                    onclick="window.location.href='account_details.php?id=<?= intval($a['ACCOUNT_ID']) ?>'">

                                <i class="bi bi-eye me-2"></i>
                                View Details
                            </button>
                        </li>

                        <li>
                            <button class="dropdown-item"
                                    type="button"
                                    onclick="window.location.href='edit_account.php?id=<?= intval($a['ACCOUNT_ID']) ?>'">

                                <i class="bi bi-pencil me-2"></i>
                                Edit Account
                            </button>
                        </li>

                        <li>
                            <hr class="dropdown-divider">
                        </li>

                        <li>
                            <button class="dropdown-item text-danger"
                                    type="button"
                                    onclick="confirmDelete(<?= intval($a['ACCOUNT_ID']) ?>)">

                                <i class="bi bi-trash me-2"></i>
                                Delete Account
                            </button>
                        </li>

                    </ul>
                </div>

                <!-- ACCOUNT BALANCE SHARE -->
                <div class="share" title="<?= $p ?>% of total">
                    <i style="width:<?= $p ?>%"></i>
                </div>

            </div>

            <?php endforeach; ?>

        </div>
    </div>

    <!-- RULES SECTION -->
    <div class="col-lg-8">
        <div class="panel">

            <h2>Rules</h2>

            <div class="tools">

                <div class="tabs-f" id="tabs">
                    <button class="on" data-f="ALL">All</button>
                    <button data-f="PENDING">Pending</button>
                    <button data-f="EXECUTED">Executed</button>
                    <button data-f="CANCELLED">Cancelled</button>
                </div>

                <input id="q"
                       class="form-control form-control-sm"
                       style="max-width:200px"
                       placeholder="Search rules..."
                       aria-label="Search rules">

            </div>

            <div class="table-responsive">

                <table class="table table-hover align-middle" id="rt">

                    <tr>
                        <th>#</th>
                        <th>From</th>
                        <th>To</th>
                        <th>Amount</th>
                        <th>Condition</th>
                        <th>Deadline</th>
                        <th>Status</th>
                    </tr>

                    <?php
                    $n = 0;

                    foreach ($rules as $row):
                        $n++;
                    ?>

                    <tr data-s="<?= htmlspecialchars($row['STATUS']) ?>">

                        <td><?= $row['RULE_ID'] ?></td>

                        <td><?= htmlspecialchars($row['FN']) ?></td>

                        <td><?= htmlspecialchars($row['TN']) ?></td>

                        <td>₹<?= number_format($row['AMOUNT'], 2) ?></td>

                        <td>
                            <?= htmlspecialchars($row['CONDITION_TYPE']) ?>
                            <span class="hint">
                                (<?= htmlspecialchars($row['CONDITION_VALUE']) ?>)
                            </span>
                        </td>

                        <td><?= $row['DEADLINE'] ?: '-' ?></td>

                        <td>
                            <span class="chip status-<?= htmlspecialchars($row['STATUS']) ?>">
                                <?= htmlspecialchars($row['STATUS']) ?>
                            </span>
                        </td>

                    </tr>

                    <?php endforeach; ?>

                </table>

            </div>

            <div class="empty"
                 id="none"
                 style="<?= $n ? 'display:none' : '' ?>">

                <?= $n ? 'No rules match.' : 'No rules yet. Create one with the New rule button.' ?>

            </div>

        </div>
    </div>

</div>

<!-- ENGINE LOGS -->
<div class="panel">

    <h2>Engine logs</h2>

    <div class="table-responsive">

        <table class="table table-hover">

            <tr>
                <th>Time</th>
                <th>Rule</th>
                <th>Action</th>
                <th>Message</th>
            </tr>

            <?php $n = 0; ?>

            <?php foreach ($logs as $l):
                $n++;
            ?>

            <tr>
                <td><?= htmlspecialchars($l['EXECUTED_AT']) ?></td>

                <td>#<?= $l['RULE_ID'] ?></td>

                <td>
                    <span class="chip status-<?= htmlspecialchars($l['EXECUTION_STATUS']) ?>">
                        <?= htmlspecialchars($l['EXECUTION_STATUS']) ?>
                    </span>
                </td>

                <td><?= htmlspecialchars($l['MESSAGE']) ?></td>
            </tr>

            <?php endforeach; ?>

            <?php if (!$n): ?>
                <tr>
                    <td colspan="4" class="empty">
                        Nothing has run yet.
                    </td>
                </tr>
            <?php endif; ?>

        </table>

    </div>
</div>

<!-- JAVASCRIPT -->
<script>

const rows = [...document.querySelectorAll('#rt tr[data-s]')];
const none = document.getElementById('none');
const tabs = document.getElementById('tabs');

let f = 'ALL';

// FILTER AND SEARCH RULES
function apply() {

    const q = document.getElementById('q').value.toLowerCase();
    let v = 0;

    rows.forEach(r => {

        const ok = (f === 'ALL' || r.dataset.s === f)
            && r.textContent.toLowerCase().includes(q);

        r.style.display = ok ? '' : 'none';

        if (ok) v++;

    });

    if (rows.length) {
        none.style.display = v ? 'none' : '';
        none.textContent = 'No rules match.';
    }
}

// FILTER BUTTONS
tabs.addEventListener('click', e => {

    const button = e.target.closest('button[data-f]');

    if (button) {

        f = button.dataset.f;

        document.querySelectorAll('#tabs button').forEach(b => {
            b.classList.toggle('on', b === button);
        });

        apply();
    }

});

// SEARCH RULES
document.getElementById('q').addEventListener('input', apply);

// DELETE CONFIRMATION
function confirmDelete(id) {

    if (confirm("Are you sure you want to delete this account?")) {
        window.location.href = "delete_account.php?id=" + id;
    }

}

</script>

<?php include 'footer.php'; ?>
