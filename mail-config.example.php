<?php
// Copier vers mail-config.local.php. Ce fichier privé reste HORS du dossier out/.
return [
    'smtp_host' => 'smtp.gmail.com',
    'smtp_port' => 465,
    'smtp_user' => 'gie.oasn@gmail.com',
    // Code d’application Google sans espaces, jamais le mot de passe du compte.
    'smtp_password' => '',
    'allowed_origins' => ['http://localhost:3000', 'http://127.0.0.1:3000', 'https://goa.sn', 'https://www.goa.sn'],
];
