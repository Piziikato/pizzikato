<?php
/**
 * Gutschein-Bestellung von pizzikato.de
 *
 * Läuft auf dem IONOS-Webspace. Nimmt das Formular entgegen, prüft die Eingaben und
 * verschickt über das Postfach noreply@pizzikato.de
 *   1. die Bestellung an info@pizzikato.de (Antworten gehen direkt an den Besteller) und
 *   2. eine Eingangsbestätigung an den Besteller.
 *
 * Zugangsdaten stehen in api/config.php. Die Datei wird beim Deployment aus den
 * GitHub-Secrets erzeugt und liegt nicht im Repository (Vorlage: server/config.example.php).
 */

declare(strict_types=1);

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function respond(int $status, bool $success, string $message = ''): never
{
    http_response_code($status);
    echo json_encode(['success' => $success, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, false, 'Methode nicht erlaubt.');
}

$configFile = __DIR__ . '/config.php';
$autoload = __DIR__ . '/vendor/autoload.php';
if (!is_file($configFile) || !is_file($autoload)) {
    error_log('pizzikato gutschein: config.php oder vendor/ fehlt');
    respond(500, false, 'Der Versand ist derzeit nicht eingerichtet.');
}
$config = require $configFile;
require $autoload;
require __DIR__ . '/mail-template.php';

// Nur Anfragen von der eigenen Website annehmen (sofern der Browser einen Origin mitsendet)
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$originPattern = $config['allowed_origin_pattern'] ?? '#^https://([a-z0-9-]+\.)?pizzikato\.de$#';
if ($origin !== '' && !preg_match($originPattern, $origin)) {
    respond(403, false, 'Anfrage nicht erlaubt.');
}

// Honeypot: dieses Feld ist für Menschen unsichtbar und muss leer bleiben
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    respond(200, true); // Bots bekommen eine Erfolgsmeldung, es wird aber nichts verschickt
}

/** Liest ein Textfeld, entfernt Steuerzeichen und begrenzt die Länge. */
function field(string $name, int $maxLength = 200, bool $multiline = false): string
{
    $value = (string) ($_POST[$name] ?? '');
    $value = $multiline
        ? preg_replace('/[^\P{C}\n\t]/u', '', str_replace("\r\n", "\n", $value))
        : preg_replace('/\p{C}/u', '', $value);
    return mb_substr(trim((string) $value), 0, $maxLength);
}

$stundenOptionen = [
    '30' => '1 Stunde (30,00 EUR)',
    '90' => '3 Stunden (90,00 EUR)',
    '150' => '5 Stunden (150,00 EUR)',
];

$daten = [
    'Gutschein für' => field('Name'),
    'Name' => field('Namerechnung'),
    'Straße' => field('Strasserechnung'),
    'PLZ' => field('PLZRechnung', 10),
    'Ort' => field('Ortrechnung'),
    'E-Mail' => field('Email', 254),
    'Telefon' => field('Telefon', 50),
    'Stunden' => $stundenOptionen[field('Stunden', 5)] ?? '',
    'Nachricht' => field('Nachricht', 3000, true),
];

$pflichtfelder = ['Gutschein für', 'Name', 'Straße', 'PLZ', 'Ort', 'E-Mail', 'Stunden'];
foreach ($pflichtfelder as $feld) {
    if ($daten[$feld] === '') {
        respond(422, false, 'Bitte fülle alle Pflichtfelder aus.');
    }
}
if (!filter_var($daten['E-Mail'], FILTER_VALIDATE_EMAIL)) {
    respond(422, false, 'Bitte gib eine gültige E-Mail-Adresse an.');
}

/** Baut eine vorkonfigurierte PHPMailer-Instanz (SMTP über das noreply-Postfach). */
function mailer(array $config): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $config['smtp_host'];
    $mail->Port = (int) $config['smtp_port'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['smtp_user'];
    $mail->Password = $config['smtp_password'];
    $mail->SMTPSecure = $config['smtp_secure'] ?? ((int) $config['smtp_port'] === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS);
    $mail->SMTPAutoTLS = $mail->SMTPSecure !== '';
    $mail->CharSet = PHPMailer::CHARSET_UTF8;
    $mail->setFrom($config['from_email'], $config['from_name']);
    return $mail;
}

$zeilen = [];
foreach ($daten as $label => $wert) {
    if ($label === 'Nachricht') {
        continue;
    }
    $zeilen[] = $label . ':' . str_repeat(' ', max(1, 16 - mb_strlen($label))) . ($wert !== '' ? $wert : '–');
}
$uebersicht = implode("\n", $zeilen);
if ($daten['Nachricht'] !== '') {
    $uebersicht .= "\n\nNachricht:\n" . $daten['Nachricht'];
}

$logo = __DIR__ . '/assets/pizzikato-logo.png';
$telefonHtml = 'ruf uns an: <a href="tel:+491631588892" style="color:' . MAIL_GOLD . ';text-decoration:none;">+49163 1588892</a>';

try {
    // 1. Bestellung an pizzikato
    $bestellung = mailer($config);
    $bestellung->addAddress($config['to_email']);
    $bestellung->addReplyTo($daten['E-Mail'], $daten['Name']);
    $bestellung->Subject = 'Neue Gutschein-Bestellung: ' . $daten['Stunden'] . ' für ' . $daten['Gutschein für'];
    $bestellung->isHTML(true);
    $bestellung->addEmbeddedImage($logo, 'logo', 'pizzikato-logo.png');
    $bestellung->Body = renderMail([
        'preheader' => $daten['Stunden'] . ' für ' . $daten['Gutschein für'] . ', bestellt von ' . $daten['Name'],
        'heading' => 'Neue Gutschein-Bestellung',
        'intro' => 'Über pizzikato.de ist eine neue Gutschein-Bestellung eingegangen.',
        'daten' => $daten,
        'button' => ['label' => 'Besteller antworten', 'href' => 'mailto:' . $daten['E-Mail']],
        'outro' => '<span style="color:' . MAIL_MUTED . ';font-size:13px;">Tipp: Ein Klick auf „Antworten“ schreibt ebenfalls direkt an den Besteller.</span>',
    ]);
    $bestellung->AltBody = "Über pizzikato.de ist eine neue Gutschein-Bestellung eingegangen.\n\n"
        . $uebersicht
        . "\n\nAuf diese E-Mail antworten, um dem Besteller direkt zu schreiben.";
    $bestellung->send();
} catch (MailException $e) {
    error_log('pizzikato gutschein: Versand der Bestellung fehlgeschlagen: ' . $e->getMessage());
    respond(502, false, 'Die Bestellung konnte nicht versendet werden.');
}

try {
    // 2. Eingangsbestätigung an den Besteller (ein Fehler hier bricht die Bestellung nicht ab)
    $bestaetigung = mailer($config);
    $bestaetigung->addAddress($daten['E-Mail'], $daten['Name']);
    $bestaetigung->addReplyTo($config['to_email'], 'pizzikato');
    $bestaetigung->Subject = 'Deine Gutschein-Bestellung bei pizzikato';
    $bestaetigung->isHTML(true);
    $bestaetigung->addEmbeddedImage($logo, 'logo', 'pizzikato-logo.png');
    $bestaetigung->Body = renderMail([
        'preheader' => 'Vielen Dank für Deine Bestellung – hier eine Übersicht Deiner Angaben.',
        'heading' => 'Vielen Dank für Deine Bestellung',
        'intro' => 'Hallo ' . e($daten['Name']) . ',<br><br>vielen Dank für Deine Gutschein-Bestellung! Wir haben folgende Angaben erhalten:',
        'daten' => $daten,
        'outro' => 'Du erhältst in Kürze eine Rechnung. Sobald der Betrag auf unserem Konto eingegangen ist, '
            . 'schicken wir Dir den Gutschein per Post zu.<br><br>'
            . 'Bei Fragen antworte einfach auf diese E-Mail oder ' . $telefonHtml . '.<br><br>'
            . 'Viele Grüße<br><strong>Erik Neumann</strong>',
    ]);
    $bestaetigung->AltBody = "Hallo {$daten['Name']},\n\n"
        . "vielen Dank für Deine Gutschein-Bestellung! Wir haben folgende Angaben erhalten:\n\n"
        . $uebersicht . "\n\n"
        . "Du erhältst in Kürze eine Rechnung. Sobald der Betrag auf unserem Konto eingegangen ist, "
        . "schicken wir Dir den Gutschein per Post zu.\n\n"
        . "Bei Fragen antworte einfach auf diese E-Mail oder ruf uns an: +49163 1588892\n\n"
        . "Viele Grüße\nErik Neumann\npizzikato – Gitarrenunterricht in Taunusstein & Wiesbaden\nhttps://pizzikato.de";
    $bestaetigung->send();
} catch (MailException $e) {
    error_log('pizzikato gutschein: Versand der Bestätigung fehlgeschlagen: ' . $e->getMessage());
}

respond(200, true);
