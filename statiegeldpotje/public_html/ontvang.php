<?php
// Neemt alleen een stand aan die met jouw geheime sleutel is ondertekend.
require __DIR__ . '/../prive/veilig.php';
eis_https();
veiligheidsheaders();

function stop(int $code): never { http_response_code($code); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') stop(405);
$body = (string) file_get_contents('php://input', false, null, 0, 200001);
if ($body === '' || strlen($body) > 200000) stop(413);
$sleutel = base64_decode(config()['openbare_sleutel'], true);
$teken = base64_decode($_SERVER['HTTP_X_HANDTEKENING'] ?? '', true);
if (!$sleutel || strlen($sleutel) !== 32 || !$teken || strlen($teken) !== 64) stop(403);
if (!sodium_crypto_sign_verify_detached($teken, $body, $sleutel)) stop(403);

$in = json_decode($body, true);
$tijd = $in['tijd'] ?? null;
if (!is_int($tijd) || abs(time() - $tijd) > 300) stop(400);

$map = __DIR__ . '/../prive/data';
$slot = fopen("$map/slot", 'c');
if (!$slot || !flock($slot, LOCK_EX)) stop(500);
$oud = is_file("$map/stand.json") ? json_decode((string) file_get_contents("$map/stand.json"), true) : null;
if ($oud && $tijd <= $oud['tijd']) stop(409); // oud bericht opnieuw afspelen kan niet

// Alleen bekende velden met het juiste type overnemen.
if (!is_int($in['saldo'] ?? null) || !is_int($in['contant'] ?? null)) stop(400);
$uit = ['tijd' => $tijd, 'saldo' => $in['saldo'], 'contant' => $in['contant'], 'delen' => []];
foreach (['s', 'i', 'u'] as $k) {
    $d = $in['delen'][$k] ?? null;
    if (!is_int($d['totaal'] ?? null) || !is_array($d['regels'] ?? null) || count($d['regels']) > 50) stop(400);
    $regels = [];
    foreach ($d['regels'] as $r) {
        if (!is_string($r['d'] ?? null) || !preg_match('/^\d{2}-\d{2}(-\d{4})?$/', $r['d']) || !is_int($r['b'] ?? null)
            || !is_string($r['n'] ?? null) || strlen($r['n']) > 160) stop(400);
        $regels[] = ['d' => $r['d'], 'b' => $r['b'], 'n' => $r['n']];
    }
    $uit['delen'][$k] = ['totaal' => $d['totaal'], 'regels' => $regels];
}
$tmp = "$map/stand." . bin2hex(random_bytes(6));
if (file_put_contents($tmp, json_encode($uit)) === false) stop(500);
chmod($tmp, 0600);
rename($tmp, "$map/stand.json");
echo 'ok';
