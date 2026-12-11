<?php
// bunq-client. Doet alleen inloggen en lezen; er zit geen betaalfunctie in.
if (PHP_SAPI !== 'cli') exit;
umask(0077);

function cfg(): array { static $c; return $c ??= require __DIR__ . '/config.php'; }

function lees(string $naam): array {
    $f = __DIR__ . "/data/$naam.json";
    return is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
}

function bewaar(string $naam, array $data): void {
    $f = __DIR__ . "/data/$naam.json";
    if (file_put_contents("$f.tmp", json_encode($data)) === false) throw new RuntimeException('Kan niet schrijven in data/.');
    chmod("$f.tmp", 0600);
    rename("$f.tmp", $f);
}

// Alleen https; http uitsluitend naar de eigen computer (testen).
function http(string $methode, string $url, array $headers = [], ?string $body = null): array {
    $deel = parse_url($url);
    if (($deel['scheme'] ?? '') !== 'https' && ($deel['host'] ?? '') !== '127.0.0.1') throw new RuntimeException('Alleen https toegestaan.');
    $kop = [];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $methode, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => $headers, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2, CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        CURLOPT_HEADERFUNCTION => function ($ch, $regel) use (&$kop) {
            $p = explode(':', $regel, 2);
            if (count($p) === 2) $kop[strtolower(trim($p[0]))] = trim($p[1]);
            return strlen($regel);
        },
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    $antwoord = curl_exec($ch);
    if ($antwoord === false) throw new RuntimeException('Verbinding mislukt: ' . curl_error($ch));
    return [(int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), (string) $antwoord, $kop];
}

function bunq(string $methode, string $pad, ?string $token, ?array $data = null, ?string $sleutel = null, ?string $serversleutel = null): array {
    $h = ['Content-Type: application/json', 'Cache-Control: no-cache', 'User-Agent: saldopagina/2.0',
        'X-Bunq-Language: nl_NL', 'X-Bunq-Region: nl_NL', 'X-Bunq-Client-Request-Id: ' . bin2hex(random_bytes(16))];
    if ($token) $h[] = "X-Bunq-Client-Authentication: $token";
    $body = $data === null ? null : json_encode($data);
    if ($body !== null && $sleutel) {
        openssl_sign($body, $sig, $sleutel, OPENSSL_ALGO_SHA256);
        $h[] = 'X-Bunq-Client-Signature: ' . base64_encode($sig);
    }
    [$code, $ruw, $kop] = http($methode, (cfg()['api_basis'] ?? 'https://api.bunq.com') . $pad, $h, $body);
    $json = json_decode($ruw, true) ?: [];
    if ($code >= 300) throw new RuntimeException("bunq $code: " . ($json['Error'][0]['error_description'] ?? 'onbekende fout'), $code);
    if ($serversleutel && cfg()['eis_handtekening']) {
        $teken = base64_decode($kop['x-bunq-server-signature'] ?? '', true);
        if (!$teken || openssl_verify($ruw, $teken, $serversleutel, OPENSSL_ALGO_SHA256) !== 1) {
            throw new RuntimeException('Handtekening van bunq ontbreekt of klopt niet; antwoord geweigerd.');
        }
    }
    return $json;
}

function zoek(array $json, string $sleutel): ?array {
    foreach ($json['Response'] ?? [] as $item) if (isset($item[$sleutel])) return $item[$sleutel];
    return null;
}

function registreer(string $access): void {
    $paar = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($paar, $prive);
    $r = bunq('POST', '/v1/installation', null, ['client_public_key' => openssl_pkey_get_details($paar)['key']]);
    $inst = zoek($r, 'Token')['token'];
    $server = zoek($r, 'ServerPublicKey')['server_public_key'];
    // Geen jokerteken voor IP-adressen: de toegang blijft aan dit adres gebonden.
    bunq('POST', '/v1/device-server', $inst, ['description' => 'statiegeldpotje', 'secret' => $access], $prive, $server);
    bewaar('context', ['access' => $access, 'sleutel' => $prive, 'installatie' => $inst, 'server' => $server]);
}

function sessie(): array {
    $c = lees('context');
    if (!$c) throw new RuntimeException('Nog niet gekoppeld: php koppel.php');
    $start = fn($c) => bunq('POST', '/v1/session-server', $c['installatie'], ['secret' => $c['access']], $c['sleutel'], $c['server']);
    try {
        $r = $start($c);
    } catch (RuntimeException $e) {
        if (!in_array($e->getCode(), [400, 401, 403], true)) throw $e;
        registreer($c['access']); // bijvoorbeeld na een nieuw IP-adres
        $c = lees('context');
        $r = $start($c);
    }
    $user = zoek($r, 'UserApiKey') ?? zoek($r, 'UserPerson') ?? zoek($r, 'UserCompany');
    return ['token' => zoek($r, 'Token')['token'], 'user' => (int) $user['id'], 'server' => $c['server']];
}

function haal(array $s, string $pad): array {
    return bunq('GET', $pad, $s['token'], null, null, $s['server']);
}

function rekeningen(array $s): array {
    $uit = [];
    foreach (haal($s, "/v1/user/{$s['user']}/monetary-account?count=200")['Response'] as $item) {
        $r = reset($item);
        if (($r['status'] ?? '') === 'ACTIVE') $uit[(int) $r['id']] = ['naam' => $r['description'], 'saldo' => $r['balance']['value']];
    }
    return $uit;
}

function betalingen(array $s, int $rekening): array {
    $pad = "/v1/user/{$s['user']}/monetary-account/$rekening/payment?count=200";
    $uit = [];
    for ($i = 0; $pad && $i < 25; $i++) {
        $j = haal($s, $pad);
        foreach ($j['Response'] as $item) $uit[] = $item['Payment'];
        $pad = $j['Pagination']['older_url'] ?? null;
        if ($pad) sleep(1); // limiet van bunq respecteren
    }
    if ($pad) throw new RuntimeException('Te veel betalingen om volledig op te tellen.');
    return $uit;
}
