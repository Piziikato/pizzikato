<?php
// Vorlage für public/api/config.php – die echte Datei erzeugt das Deployment
// aus den GitHub-Secrets. Niemals mit echtem Passwort ins Repository einchecken!
return [
    'smtp_host' => 'smtp.ionos.de',
    'smtp_port' => 587,
    'smtp_user' => 'noreply@pizzikato.de',
    'smtp_password' => 'HIER-DAS-PASSWORT',
    'from_email' => 'noreply@pizzikato.de',
    'from_name' => 'pizzikato',
    'to_email' => 'info@pizzikato.de',
];
