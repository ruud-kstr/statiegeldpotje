<?php
// Koppelen met bunq en de rekening kiezen.
require __DIR__ . '/bunq.php';
$c = cfg();
$vraag = function (string $t): string { echo $t; return trim((string) fgets(STDIN)); };
try {
    $state = bin2hex(random_bytes(16));
    echo "Open dit adres in je browser en geef toestemming:\n\n",
        ($c['oauth_url'] ?? 'https://oauth.bunq.com/auth'), '?', http_build_query(['response_type' => 'code',
        'client_id' => $c['client_id'], 'redirect_uri' => $c['redirect_url'], 'state' => $state]), "\n\n";
    $delen = preg_split('/\s+/', $vraag('Plak hier de regel van code.php: '));
    if (count($delen) !== 2 || !hash_equals($state, $delen[1])) exit("Ongeldige regel, begin opnieuw.\n");
    [$code, $ruw] = http('POST', ($c['token_url'] ?? 'https://api.oauth.bunq.com/v1/token') . '?' . http_build_query([
        'grant_type' => 'authorization_code', 'code' => $delen[0], 'redirect_uri' => $c['redirect_url'],
        'client_id' => $c['client_id'], 'client_secret' => $c['client_secret']]));
    $access = json_decode($ruw, true)['access_token'] ?? null;
    if ($code >= 300 || !$access) exit("bunq gaf geen toegang ($code).\n");
    registreer($access);
    $lijst = rekeningen(sessie());
    foreach ($lijst as $id => $r) echo "  $id  {$r['naam']}  (EUR {$r['saldo']})\n";
    $id = (int) $vraag('Nummer van de potrekening: ');
    if (!isset($lijst[$id])) exit("Dat nummer staat niet in de lijst.\n");
    bewaar('keuze', ['rekening' => $id]);
    echo "Gekoppeld. Test nu met: php ophalen.php\n";
} catch (Throwable $e) {
    exit($e->getMessage() . "\n");
}
