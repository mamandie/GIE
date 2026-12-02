<?php
declare(strict_types=1);

// Le build place le service PHP dans _mail ; en développement il reste dans server/.
$mailRoot = is_file(__DIR__ . '/_mail/contact.php')
    ? __DIR__ . '/_mail'
    : dirname(__DIR__, 2) . '/server/mail';
$mailConfigPath = dirname(__DIR__, 2) . '/mail-config.local.php';
$mailLogoPath = dirname(__DIR__) . '/images/logo-mail-transparent.png';
require $mailRoot . '/contact.php';
