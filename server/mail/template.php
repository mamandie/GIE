<?php
declare(strict_types=1);

function contactEmailHtml(array $data): string
{
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $name = $escape($data['name']);
    $email = $escape($data['email']);
    $emailHref = $escape('mailto:' . rawurlencode($data['email']));
    $organization = $escape($data['organization'] ?: 'Non précisée');
    $phone = $escape(($data['phone'] ?? '') ?: 'Non précisé');
    $subject = $escape($data['subject']);
    $message = nl2br($escape($data['message']));
    $date = (new DateTimeImmutable('now', new DateTimeZone('Africa/Dakar')))->format('d/m/Y à H:i');
    $reply = $escape('mailto:' . rawurlencode($data['email']) . '?subject=' . rawurlencode('Re: ' . $data['subject']));
    return <<<HTML
<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Nouveau contact — GIE Opportunité d’Afrique</title></head>
<body style="margin:0;padding:0;background-color:#eef1f5;color:#102840;font-family:Arial,Helvetica,sans-serif;">
<div style="display:none;max-height:0;overflow:hidden;">{$name} vous contacte : {$subject}.</div>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#eef1f5;">
<tr><td align="center" style="padding:32px 12px;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;background-color:#ffffff;border-radius:20px;overflow:hidden;border:1px solid #e0e6ed;">
<tr><td style="height:5px;background-color:#e8b74f;font-size:0;">&nbsp;</td></tr>
<tr><td align="center" bgcolor="#04152b" style="padding:24px 24px 20px;background-color:#04152b;text-align:center;border-bottom:1px solid #e5eaf0;">
<table role="presentation" align="center" cellspacing="0" cellpadding="0" style="margin:0 auto 12px;"><tr><td align="center"><img src="cid:gie-logo" width="96" height="96" alt="Logo doré du GIE Opportunité d’Afrique" style="display:block;width:96px;height:96px;border:0;"></td></tr></table>
<p style="margin:0 0 8px;color:#e8b74f;font-size:11px;font-weight:bold;letter-spacing:2px;">GIE OPPORTUNITÉ D’AFRIQUE</p>
<p style="margin:0;color:#e8b74f;font-size:18px;font-weight:bold;line-height:1.4;">Une nouvelle rencontre commence ici.</p>
</td></tr>
<tr><td style="padding:32px 32px 20px;">
<p style="margin:0 0 12px;color:#9a6d19;font-size:11px;font-weight:bold;letter-spacing:2px;">NOUVEAU MESSAGE DU SITE</p>
<h1 style="margin:0 0 12px;font-size:26px;line-height:1.3;color:#04152b;">{$subject}</h1>
<p style="margin:0;color:#66768a;font-size:14px;line-height:1.7;">Un visiteur souhaite échanger avec le GIE. Retrouvez ses coordonnées et son message ci-dessous.</p>
</td></tr>
<tr><td style="padding:0 32px 24px;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f5f7fa;border:1px solid #e5eaf0;border-radius:12px;">
<tr><td style="padding:20px 20px 6px;color:#738095;font-size:11px;letter-spacing:1px;">CONTACT</td></tr>
<tr><td style="padding:0 20px 6px;color:#102840;font-size:18px;font-weight:bold;overflow-wrap:anywhere;">{$name}</td></tr>
<tr><td style="padding:0 20px 18px;font-size:14px;overflow-wrap:anywhere;"><a href="{$emailHref}" style="color:#225d93;text-decoration:underline;">{$email}</a></td></tr>
<tr><td style="padding:14px 20px 20px;border-top:1px solid #e5eaf0;color:#66768a;font-size:13px;line-height:1.7;"><strong style="color:#102840;">Organisation :</strong> {$organization}<br><strong style="color:#102840;">Téléphone :</strong> {$phone}<br><strong style="color:#102840;">Reçu le :</strong> {$date} (Dakar)</td></tr>
</table>
</td></tr>
<tr><td style="padding:0 32px 28px;">
<p style="margin:0 0 12px;color:#738095;font-size:11px;letter-spacing:1px;">SON MESSAGE</p>
<div style="border-left:3px solid #e8b74f;padding:4px 0 4px 18px;color:#263e55;font-size:15px;line-height:1.8;overflow-wrap:anywhere;">{$message}</div>
</td></tr>
<tr><td style="padding:0 32px 32px;">
<table role="presentation" cellspacing="0" cellpadding="0"><tr><td style="background-color:#e8b74f;border-radius:8px;"><a href="{$reply}" style="display:inline-block;padding:16px 24px;color:#04152b;font-size:14px;font-weight:bold;text-decoration:none;">Répondre à {$name} &rarr;</a></td></tr></table>
<p style="margin:16px 0 0;color:#738095;font-size:12px;line-height:1.6;">Vous pouvez aussi utiliser le bouton « Répondre » de votre messagerie : la réponse sera adressée directement au visiteur.</p>
</td></tr>
<tr><td align="center" style="padding:24px;background-color:#f5f7fa;border-top:1px solid #e5eaf0;">
<p style="margin:0 0 6px;color:#102840;font-size:13px;font-weight:bold;">GIE Opportunité d’Afrique</p>
<p style="margin:0;color:#738095;font-size:12px;line-height:1.7;">Des talents, des idées, un avenir commun.<br>Message transmis depuis le formulaire de contact du site.</p>
</td></tr>
</table>
<p style="margin:18px 0 0;color:#8692a2;font-size:11px;line-height:1.6;">Destinataire : gie.oasn@gmail.com · Informations confiées pour répondre à cette demande.</p>
</td></tr></table>
</body></html>
HTML;
}

function contactEmailText(array $data): string
{
    return "GIE Opportunité d’Afrique — Nouveau contact\n\n"
        . "Objet : {$data['subject']}\nNom : {$data['name']}\nE-mail : {$data['email']}\n"
        . 'Téléphone : ' . (($data['phone'] ?? '') ?: 'Non précisé') . "\n"
        . 'Organisation : ' . ($data['organization'] ?: 'Non précisée') . "\n\n"
        . "Message :\n{$data['message']}\n\nRépondre à : {$data['email']}\n";
}
