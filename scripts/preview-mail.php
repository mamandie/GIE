<?php
require dirname(__DIR__) . '/server/mail/template.php';
$data = [
    'name' => 'Aminata Diop', 'email' => 'aminata@example.com',
    'organization' => 'Organisation partenaire', 'subject' => 'Devenir partenaire',
    'message' => "Bonjour,\n\nNous souhaitons échanger avec votre équipe autour d’un projet agricole et numérique au Sénégal.\n\nSeriez-vous disponibles pour une rencontre ?\n\nBien cordialement,\nAminata Diop",
];
$html = contactEmailHtml($data);
$logo = base64_encode(file_get_contents(dirname(__DIR__) . '/public/images/logo-mail-transparent.png'));
$destination = $argv[1] ?? '/tmp/gie-contact-email-preview.html';
file_put_contents($destination, str_replace('cid:gie-logo', 'data:image/png;base64,' . $logo, $html));
echo $destination . PHP_EOL;
