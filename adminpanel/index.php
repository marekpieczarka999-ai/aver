<?php
$DOZWOLONE_IP = '109.196.91.91';

if (($_SERVER['REMOTE_ADDR'] ?? '') !== $DOZWOLONE_IP) {
    http_response_code(404);
    exit;
}
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
date_default_timezone_set('Europe/Warsaw');

$plik = __DIR__ . '/wejscia.php';
$wpisy = [];
if (is_file($plik)) {
    foreach (array_slice(file($plik, FILE_IGNORE_NEW_LINES), 1) as $l) {
        $w = json_decode($l, true);
        if ($w) $wpisy[] = $w;
    }
}
$wpisy = array_reverse($wpisy);
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

function urzadzenie($ua) {
    $sys = 'Inny';
    foreach (['Android'=>'Android','iPhone'=>'iPhone','iPad'=>'iPad','Windows'=>'Windows','Mac OS'=>'Mac','Linux'=>'Linux'] as $k=>$v)
        if (stripos($ua, $k) !== false) { $sys = $v; break; }
    $prz = 'inna przeglądarka';
    foreach (['Edg'=>'Edge','OPR'=>'Opera','Firefox'=>'Firefox','Chrome'=>'Chrome','Safari'=>'Safari'] as $k=>$v)
        if (stripos($ua, $k) !== false) { $prz = $v; break; }
    return "$sys, $prz";
}
$dzis = array_filter($wpisy, fn($w) => date('Y-m-d', $w['czas']) === date('Y-m-d'));
?>
<!DOCTYPE html>
<html lang="pl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta http-equiv="refresh" content="30">
<title>Admin panel</title>
<style>
body{margin:0;padding:24px 14px;background:#0b0b0e;color:#fff;font:15px system-ui,sans-serif}
main{max-width:800px;margin:auto}
h1{margin:0 0 16px;font-size:26px}
.boxy{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px}
.boxy div{flex:1;min-width:130px;padding:14px;border-radius:14px;background:#ffffff12;border-left:3px solid #ff2d3f}
.boxy b{display:block;font-size:24px}
.tab{overflow-x:auto;border-radius:14px;background:#ffffff0d}
table{width:100%;border-collapse:collapse}
th,td{padding:10px 12px;text-align:left;border-bottom:1px solid #ffffff14;white-space:nowrap}
th{color:#ff6b76;font-size:12px;text-transform:uppercase}
</style>
</head>
<body>
<main>
<h1>Admin panel</h1>
<div class="boxy">
  <div>Dzisiaj wejść<b><?= count($dzis) ?></b></div>
  <div>Różnych IP dzisiaj<b><?= count(array_unique(array_column($dzis, 'ip'))) ?></b></div>
  <div>Zapisanych wejść<b><?= count($wpisy) ?></b></div>
</div>
<div class="tab">
<table>
<tr><th>Kiedy</th><th>IP</th><th>Urządzenie</th></tr>
<?php foreach ($wpisy as $w): ?>
<tr><td><?= date('d.m H:i:s', $w['czas']) ?></td><td><?= $h($w['ip']) ?></td><td title="<?= $h($w['ua']) ?>"><?= $h(urzadzenie($w['ua'])) ?></td></tr>
<?php endforeach; ?>
<?php if (!$wpisy): ?><tr><td colspan="3">Jeszcze nikt nie wszedł.</td></tr><?php endif; ?>
</table>
</div>
</main>
</body>
</html>
