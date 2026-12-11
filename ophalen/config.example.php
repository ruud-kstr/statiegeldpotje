<?php
// Kopieer naar config.php. Dit bevat je bunq-gegevens: alleen op je server, nooit op GitHub.
return [
    'client_id'     => '',
    'client_secret' => '',
    'redirect_url'  => 'https://jouwdomein.nl/code.php',
    'website_url'   => 'https://jouwdomein.nl/ontvang.php',

    // Weiger antwoorden van bunq zonder geldige handtekening. Laat op true staan.
    'eis_handtekening' => true,

    // Correcties. De nummers zie je met: php ophalen.php --lijst
    // 's' = blikjes + flesjes, 'i' = extra inleg, 'u' = verbrast, '-' = verbergen
    'verplaats' => [],   // bijv. [12345 => 's']
    'notities'  => [],   // bijv. [12345 => 'vrijdagkoeken']  (zichtbaar voor iedereen)
    'contant'   => 0.00, // statiegeld in de kas dat niet op de rekening staat
];
