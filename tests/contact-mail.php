<?php
declare(strict_types=1);

require dirname(__DIR__) . '/server/mail/functions.php';
require dirname(__DIR__) . '/server/mail/mailer.php';

$checks = 0;
function check(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) throw new RuntimeException($label);
    $checks++;
}
function rejects(array $input, string $label): void
{
    try {
        validateContact($input);
    } catch (InvalidArgumentException) {
        check(true, $label);
        return;
    }
    check(false, $label);
}

$valid = [
    'name' => 'Aminata Diop', 'email' => 'aminata@example.com', 'organization' => '',
    'subject' => 'Devenir partenaire', 'message' => "Bonjour, nous souhaitons collaborer.\nMerci !",
    'consent' => 'on', 'website' => '',
];
check(validateContact($valid)['name'] === 'Aminata Diop', 'Valider un vrai message');
check(validateContact($valid)['phone'] === '', 'Téléphone facultatif pour les anciens formulaires');
$withPhone = validateContact(array_replace($valid, ['phone' => ' +221 77 123 45 67 ']));
check($withPhone['phone'] === '+221 77 123 45 67', 'Conserver un numéro international sans espaces superflus');
check(str_contains(contactEmailHtml($withPhone), '+221 77 123 45 67'), 'Téléphone dans le mail HTML');
check(str_contains(contactEmailText($withPhone), '+221 77 123 45 67'), 'Téléphone dans le mail texte');
check(str_contains(contactEmailHtml(array_replace($valid, ['phone' => '<b>test</b>'])), '&lt;b&gt;test&lt;/b&gt;'), 'Échapper le téléphone dans le mail HTML');
check(validateContact(array_replace($valid, ['message' => str_repeat('é', 5000)]))['message'] !== '', 'Compter les caractères Unicode');
foreach ([
    ['email' => "aminata@example.com\r\nBcc: autre@example.com"],
    ['name' => "Aminata\r\nBcc: autre@example.com"],
    ['email' => 'adresse-invalide'], ['email' => ['aminata@example.com']],
    ['consent' => false], ['subject' => 'Objet inventé'], ['website' => 'spam.example'],
    ['message' => 'Court'], ['message' => str_repeat('é', 5001)],
    ['phone' => str_repeat('1', 41)], ['phone' => ['123']], ['phone' => "123\r\n456"],
    ['phone' => 'bonjour'], ['phone' => '123'], ['phone' => str_repeat('1', 16)],
] as $invalid) rejects(array_replace($valid, $invalid), 'Rejeter ' . array_key_first($invalid));

$unsafe = validateContact(array_replace($valid, [
    'name' => '<b>Aminata</b>', 'message' => '<script>alert("test")</script> & du texte',
    'to' => 'intrus@example.com',
]));
$mail = createContactMail(mailConfiguration(['smtp_password' => 'test-only']), $unsafe, dirname(__DIR__) . '/public/images/logo-mail-transparent.png');
check(count($mail->getToAddresses()) === 1 && $mail->getToAddresses()[0][0] === 'gie.oasn@gmail.com', 'Destinataire imposé côté serveur');
check(array_values($mail->getReplyToAddresses())[0][0] === 'aminata@example.com', 'Répondre au visiteur');
check(!str_contains($mail->Body, '<script>') && str_contains($mail->Body, '&lt;script&gt;'), 'Échapper le contenu HTML');
check(str_contains($mail->Body, '&lt;b&gt;Aminata&lt;/b&gt;'), 'Échapper le nom dans tout le modèle');
check($mail->preSend(), 'Assembler le vrai message MIME sans envoyer');
$mime = $mail->getSentMIMEMessage();
check(str_contains($mime, 'Content-ID: <gie-logo>') && count($mail->getAttachments()) === 1, 'Logo transparent embarqué dans le mail');
check(str_contains($mime, 'multipart/alternative'), 'Version HTML et texte');
check(str_contains($mime, 'Reply-To:') && str_contains($mime, 'aminata@example.com'), 'Reply-To dans le MIME');
check($mail->SMTPSecure !== '' && $mail->SMTPAuth, 'SMTP authentifié et chiffré');

$ip = 'test-' . bin2hex(random_bytes(16));
for ($i = 0; $i < 5; $i++) check(allowContactAttempt($ip), 'Autoriser cinq demandes');
check(!allowContactAttempt($ip), 'Limiter la sixième demande');
echo "OK — {$checks} vérifications (aucun e-mail envoyé).\n";
