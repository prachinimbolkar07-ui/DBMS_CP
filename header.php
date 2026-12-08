<?php $cur = basename($_SERVER['SCRIPT_NAME']);
$nav = ['dashboard.php'=>['bi-grid-1x2-fill','Dashboard'],'create_rule.php'=>['bi-plus-circle-fill','Create New Rule'],'run_engine.php'=>['bi-play-circle-fill','Run Engine Manually'],'test_concurrency.php'=>['bi-lightning-charge-fill','Test Concurrency'],'add_account.php'=>['bi-person-plus-fill','Add New Account']]; ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($title ?? 'TrustFlow') ?> | TrustFlow</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet"></head><body>
<div class="shell"><aside class="side"><a class="brand" href="index.php"><span class="logo">TF</span>TrustFlow</a><div class="lbl">MENU</div>
<?php foreach($nav as $f=>$n): ?><a class="nl <?= $cur===$f?'on':'' ?>" href="<?= $f ?>"><i class="bi <?= $n[0] ?>"></i><?= $n[1] ?></a><?php endforeach; ?>
<div class="foot">Conditional Transaction Engine</div></aside><main class="main">