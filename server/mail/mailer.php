<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/template.php';

function createContactMail(array $config, array $data, string $logoPath): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $config['smtp_host'];
    $mail->Port = $config['smtp_port'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['smtp_user'];
    $mail->Password = $config['smtp_password'];
    $mail->SMTPSecure = $config['smtp_port'] === 465
        ? PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Timeout = 15;
    $mail->CharSet = PHPMailer::CHARSET_UTF8;
    $mail->setFrom($config['smtp_user'], 'GIE Opportunité d’Afrique — Site web');
    // Le destinataire est fixé côté serveur, jamais fourni par le navigateur.
    $mail->addAddress('gie.oasn@gmail.com', 'GIE Opportunité d’Afrique');
    $mail->addReplyTo($data['email'], $data['name']);
    $mail->Subject = '[Site GIE] ' . $data['subject'] . ' — ' . $data['name'];
    $mail->isHTML(true);
    $mail->Body = contactEmailHtml($data);
    $mail->AltBody = contactEmailText($data);
    $mail->addEmbeddedImage($logoPath, 'gie-logo', 'logo-gie.png', 'base64', 'image/png');
    return $mail;
}
