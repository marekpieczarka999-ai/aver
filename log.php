<?php
// zapisuje wejście na stronę (wywoływane z index.html)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(404); exit; }

$plik = __DIR__ . '/adminpanel/wejscia.php';
$guard = "<?php http_response_code(404); exit; ?>\n"; // dzięki temu logu nie da się otworzyć z przeglądarki

$wpis = json_encode([
    'czas' => time(),
    'ip'   => $_SERVER['REMOTE_ADDR'] ?? '',
    'ua'   => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 300),
], JSON_INVALID_UTF8_SUBSTITUTE);

$f = fopen($plik, 'c+');
if (!$f) { http_response_code(500); exit; }
flock($f, LOCK_EX);
$linie = array_slice(explode("\n", trim(stream_get_contents($f))), 1);
$linie[] = $wpis;
$linie = array_slice($linie, -500); // trzymamy 500 ostatnich
ftruncate($f, 0);
rewind($f);
fwrite($f, $guard . implode("\n", $linie) . "\n");
flock($f, LOCK_UN);
fclose($f);
http_response_code(204);
