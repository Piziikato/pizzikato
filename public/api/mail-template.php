<?php
/**
 * HTML-Vorlage für die E-Mails des Gutschein-Formulars.
 *
 * Aufbau mit Tabellen und Inline-Styles, damit die Darstellung auch in Outlook, Gmail & Co.
 * stimmt. Das Logo wird als eingebettetes Bild (cid:logo) mitgeschickt und muss daher
 * nicht aus dem Internet nachgeladen werden.
 */

declare(strict_types=1);

const MAIL_GOLD = '#ad8330';
const MAIL_TEXT = '#3c3c3c';
const MAIL_MUTED = '#8a8a8a';
const MAIL_DARK = '#262629';
const MAIL_FONT = "Poppins, 'Helvetica Neue', Helvetica, Arial, sans-serif";

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * @param array{
 *   preheader: string,
 *   heading: string,
 *   intro: string,
 *   daten: array<string, string>,
 *   outro?: string,
 *   button?: array{label: string, href: string},
 * } $mail  intro/outro sind bereits fertiges (escaptes) HTML, alles andere wird hier escapt
 */
function renderMail(array $mail): string
{
    $font = MAIL_FONT;
    $gold = MAIL_GOLD;
    $text = MAIL_TEXT;
    $muted = MAIL_MUTED;
    $dark = MAIL_DARK;
    $heading = e($mail['heading']);
    $preheader = e($mail['preheader']);

    $rows = '';
    foreach ($mail['daten'] as $label => $wert) {
        if ($label === 'Nachricht') {
            continue;
        }
        $wertHtml = $wert !== '' ? e($wert) : '–';
        if ($label === 'E-Mail' && $wert !== '') {
            $wertHtml = '<a href="mailto:' . e($wert) . '" style="color:' . $gold . ';text-decoration:none;">' . e($wert) . '</a>';
        }
        $rows .= '<tr>'
            . '<td style="padding:10px 0;border-bottom:1px solid #ececec;width:140px;vertical-align:top;font-family:' . $font . ';font-size:14px;color:' . $muted . ';">' . e($label) . '</td>'
            . '<td style="padding:10px 0;border-bottom:1px solid #ececec;vertical-align:top;font-family:' . $font . ';font-size:15px;color:' . $text . ';">' . $wertHtml . '</td>'
            . '</tr>';
    }

    $nachricht = '';
    if (($mail['daten']['Nachricht'] ?? '') !== '') {
        $nachricht = '<tr><td style="padding:24px 40px 0 40px;">'
            . '<div style="font-family:' . $font . ';font-size:14px;color:' . $muted . ';padding-bottom:6px;">Nachricht</div>'
            . '<div style="font-family:' . $font . ';font-size:15px;line-height:1.6;color:' . $text . ';background:#f7f7f7;border-left:3px solid ' . $gold . ';padding:14px 16px;">'
            . nl2br(e($mail['daten']['Nachricht']))
            . '</div></td></tr>';
    }

    $button = '';
    if (isset($mail['button'])) {
        $button = '<tr><td style="padding:28px 40px 0 40px;">'
            . '<a href="' . e($mail['button']['href']) . '" style="display:inline-block;background:' . $gold . ';color:#ffffff;font-family:' . $font . ';font-size:15px;text-decoration:none;padding:12px 26px;">'
            . e($mail['button']['label']) . '</a></td></tr>';
    }

    $outro = isset($mail['outro'])
        ? '<tr><td style="padding:28px 40px 0 40px;font-family:' . $font . ';font-size:15px;line-height:1.6;color:' . $text . ';">' . $mail['outro'] . '</td></tr>'
        : '';

    return <<<HTML
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>{$heading}</title>
</head>
<body style="margin:0;padding:0;background:#f2f2f2;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">{$preheader}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f2f2f2;">
  <tr>
    <td align="center" style="padding:32px 12px;">
      <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background:#ffffff;">
        <tr>
          <td style="padding:32px 40px 28px 40px;border-bottom:3px solid {$gold};">
            <a href="https://pizzikato.de" style="text-decoration:none;"><img src="cid:logo" width="200" height="40" alt="pizzikato" style="display:block;border:0;width:200px;height:auto;"></a>
          </td>
        </tr>
        <tr>
          <td style="padding:36px 40px 0 40px;font-family:{$font};">
            <h1 style="margin:0;font-family:{$font};font-size:24px;line-height:1.3;font-weight:600;text-transform:uppercase;color:{$text};">{$heading}</h1>
          </td>
        </tr>
        <tr>
          <td style="padding:16px 40px 0 40px;font-family:{$font};font-size:15px;line-height:1.6;color:{$text};">{$mail['intro']}</td>
        </tr>
        <tr>
          <td style="padding:20px 40px 0 40px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">{$rows}</table>
          </td>
        </tr>
        {$nachricht}
        {$button}
        {$outro}
        <tr>
          <td style="padding:36px 40px 0 40px;"></td>
        </tr>
        <tr>
          <td style="background:{$dark};padding:24px 40px;font-family:{$font};font-size:13px;line-height:1.7;color:#bdbdbd;">
            <strong style="color:#ffffff;">pizzikato</strong> – Gitarrenunterricht in Taunusstein &amp; Wiesbaden<br>
            Erik Neumann · Albert Schweitzer Straße 10 · 65232 Taunusstein<br>
            <a href="tel:+491631588892" style="color:#bdbdbd;text-decoration:none;">+49163 1588892</a> ·
            <a href="mailto:info@pizzikato.de" style="color:#bdbdbd;text-decoration:none;">info@pizzikato.de</a> ·
            <a href="https://pizzikato.de" style="color:{$gold};text-decoration:none;">pizzikato.de</a>
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
</body>
</html>
HTML;
}
