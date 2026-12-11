# Statiegeldpotje

Een openbare kassabon voor het statiegeld van je afdeling, club of studentenhuis.
Iedereen ziet wat er in de pot zit en kan zelf bijdragen via bunq.me.

<p align="center">
  <img src="docs/screenshot.png" width="390" alt="De statiegeldbon met voorbeeldgegevens: rubrieken, saldo en twee knoppen om in te leggen">
</p>

<p align="center"><em>Voorbeeldgegevens</em></p>

## Wat je krijgt

- Het saldo, met een gele markeerstreep
- Drie uitklapbare rubrieken: blikjes + flesjes, extra inleg en uitgaven ("verbrast")
- Een schatting van het aantal ingeleverde blikjes en flesjes
- Twee knoppen: statiegeld inleveren en extra inleg doen
- Automatisch bijwerken, elk kwartier
- Geen database, geen JavaScript, geen namen of rekeningnummers op de pagina

## Wat je nodig hebt

- Een bunq-rekening met **Pro of Elite** (nodig voor de API)
- Een aparte rekening voor het potje
- Je bunq.me-naam
- Eigen webhosting met een domein en https
- PHP 8.1 of hoger, met curl, openssl en sodium
- SSH-toegang en cron

Iedereen draait een eigen kopie op eigen hosting en koppelt zijn eigen bunq.
Er is geen centrale dienst en niemand anders ziet je gegevens.

## Lees dit eerst: wat de koppeling mag

De koppeling met bunq loopt via OAuth. Die is **niet alleen-lezen**.

De scripts zelf lezen alleen je rekeningen en betalingen. Maar het token dat op je
server staat, mag volgens bunq standaard meer. Wie het in handen krijgt, kan mogelijk:

| Actie | Risico |
|---|---|
| Rekeningen en betalingen lezen | Inzage in de gekoppelde rekening(en) |
| Geld verplaatsen tussen je eigen rekeningen | Het geld blijft van jou, maar kan verplaatst worden |
| Nieuwe (sub)rekeningen aanmaken | Idem |
| Een betaling naar iemand anders klaarzetten | Gaat pas door als jij hem in de bunq-app goedkeurt |
| Betaalverzoeken aanmaken | Verzoeken uit jouw naam |
| Kaarten aanmaken en beheren | Ook onderdeel van de standaardrechten |

Zo beperk je het risico:

1. **Vink bij het koppelen alleen de potrekening aan.** Controleer daarna dat
   `php koppel.php` maar één rekening toont. Of alle rechten hierboven strikt tot die
   rekening beperkt blijven, hebben we in de documentatie van bunq niet kunnen vaststellen.
2. **Keur nooit een betaling goed die je niet herkent.**
3. Gebruik een hostingaccount zonder andere websites, met een uniek wachtwoord en
   tweestapsverificatie. Verbind alleen via SSH of SFTP.
4. Zet meldingen aan in de bunq-app.
5. **Vertrouw je het niet? Trek dan meteen de koppeling in via de bunq-app.**

## Installeren

Zo ziet de map van je domein eruit:

```
jouwdomein.nl/
├── public_html/   de pagina (openbaar)
├── prive/         instellingen en de laatste stand
└── ophalen/       de bunq-koppeling (nooit in public_html)
```

1. Download Statiegeldpotje (groene knop **Code** → **Download ZIP**) en zet de mappen
   `public_html`, `prive` en `ophalen` in de map van je domein. Neem ook de verborgen
   `.htaccess`-bestanden mee: die schermen de mappen af.
2. Kopieer de voorbeeldinstellingen:
   ```
   cp prive/config.example.php prive/config.php
   cp ophalen/config.example.php ophalen/config.php
   ```
3. Controleer je server. Alles moet `[ok]` zijn:
   ```
   cd ophalen
   php controle.php
   ```
4. Zet de rechten dicht:
   ```
   chmod 700 . data ../prive/data
   chmod 600 config.php
   ```
5. Maak je sleutels met `php sleutels.php`. Zet de openbare sleutel en je
   bunq.me-naam in `prive/config.php`.
6. Maak in de bunq-app een OAuth-client met als redirect-URL
   `https://jouwdomein.nl/code.php`.
7. Vul in `ophalen/config.php` de Client ID, Client Secret en je domein in.
8. Koppel en haal de eerste stand op:
   ```
   php koppel.php
   php ophalen.php
   ```
9. Verwijder de koppelpagina: `rm ../public_html/code.php`
10. Stel een cronjob in:
    ```
    */15 * * * * /pad/naar/php /pad/naar/jouwdomein.nl/ophalen/ophalen.php
    ```

## Gebruik

**Indelen.** Een bijschrijving met "statiegeld" in de omschrijving komt bij
*blikjes + flesjes*, andere bijschrijvingen bij *extra inleg* en afschrijvingen bij
*verbrast*.

**Corrigeren.** Met `php ophalen.php --lijst` zie je de nummers van de betalingen. In
`ophalen/config.php` kun je een betaling verplaatsen, verbergen of een notitie geven.
Notities zijn zichtbaar voor iedereen.

**Namen aanpassen.** De kop van de bon en de namen van de rubrieken staan in
`prive/config.php`.

**Blikjesteller.** Het bedrag aan statiegeld gedeeld door € 0,15. Grote flessen leveren
€ 0,25 op, dus het is een schatting.

## Goed om te weten

- De pagina is openbaar voor iedereen die het adres kent. Zoekmachines worden gevraagd
  haar niet op te nemen.
- bunq bindt de koppeling aan het IP-adres van je server. Verandert dat, dan probeert
  het script zich opnieuw te registreren. Dit is nog niet in de praktijk getest.
- Zet `config.php` en de mappen `data` nooit op GitHub en stuur ze naar niemand.

## Licentie

GPL-3.0, zie [LICENSE](LICENSE). Het GitHub-icoon onder de bon komt uit
[Octicons](https://github.com/primer/octicons) (MIT-licentie, © GitHub Inc.).

Statiegeldpotje is een onafhankelijk project en is niet verbonden aan of goedgekeurd
door bunq. Gebruik is op eigen risico.
