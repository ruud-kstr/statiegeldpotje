<?php
// Eenmalig: maakt het sleutelpaar waarmee het ophaalscript berichten ondertekent.
require __DIR__ . '/bunq.php';
if (lees('teken')) exit("Er is al een sleutel (data/teken.json).\n");
$paar = sodium_crypto_sign_keypair();
bewaar('teken', ['geheim' => base64_encode(sodium_crypto_sign_secretkey($paar))]);
echo "Zet dit in prive/config.php bij openbare_sleutel:\n";
echo base64_encode(sodium_crypto_sign_publickey($paar)), "\n";
