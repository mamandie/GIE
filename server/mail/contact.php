<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function respond(int $status, string $message): never
{
    http_response_code($status);
    echo json_encode(['ok' => $status === 200, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $private = is_file($mailConfigPath) ? require $mailConfigPath : [];
    $config = mailConfiguration(is_array($private) ? $private : []);
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && !in_array($origin, $config['allowed_origins'], true)) {
        respond(403, 'Ce site n’est pas autorisé à envoyer un message.');
    }
    if ($origin !== '') {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        http_response_code(204);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST, OPTIONS');
        respond(405, 'Utilisez le formulaire pour nous contacter.');
    }
    if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
        respond(415, 'Le formulaire doit être envoyé au format JSON.');
    }
    // Limiter aussi la lecture lorsque Content-Length est absent ou falsifié.
    $body = file_get_contents('php://input', false, null, 0, 32769);
    if ($body === false || strlen($body) > 32768) {
        respond(413, 'Votre message est trop volumineux.');
    }
    try {
        $data = validateContact(json_decode($body, true, 16, JSON_THROW_ON_ERROR));
    } catch (InvalidArgumentException | JsonException $error) {
        respond(422, $error instanceof JsonException ? 'Le message est invalide.' : $error->getMessage());
    }
    if ($config['smtp_password'] === '' || !is_file(__DIR__ . '/vendor/autoload.php')) {
        respond(503, 'L’envoi est momentanément indisponible. Vous pouvez écrire directement à gie.oasn@gmail.com.');
    }
    // REMOTE_ADDR uniquement : les en-têtes proxy envoyés par le visiteur ne sont pas fiables.
    if (!allowContactAttempt($_SERVER['REMOTE_ADDR'] ?? 'unknown')) {
        header('Retry-After: 900');
        respond(429, 'Vous avez envoyé plusieurs demandes. Veuillez patienter 15 minutes.');
    }

    require_once __DIR__ . '/mailer.php';
    $mail = createContactMail($config, $data, $mailLogoPath);
    $mail->send();
    respond(200, 'Merci, votre message a bien été envoyé. Nous reviendrons vers vous.');
} catch (Throwable $error) {
    // Ni identifiants SMTP, ni contenu du formulaire dans les logs ou la réponse.
    error_log('GIE contact: échec du service (' . get_class($error) . ').');
    respond(502, 'L’envoi a échoué. Veuillez réessayer ou écrire à gie.oasn@gmail.com.');
}
