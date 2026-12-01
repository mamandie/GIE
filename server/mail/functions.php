<?php
declare(strict_types=1);

function mailConfiguration(array $private): array
{
    $get = static fn(string $env, string $key, mixed $default): mixed => getenv($env) !== false
        ? getenv($env) : ($private[$key] ?? $default);
    $origins = $get('MAIL_ALLOWED_ORIGINS', 'allowed_origins', [
        'http://localhost:3000', 'http://127.0.0.1:3000', 'https://goa.sn', 'https://www.goa.sn',
    ]);
    return [
        'smtp_host' => (string) $get('MAIL_SMTP_HOST', 'smtp_host', 'smtp.gmail.com'),
        'smtp_port' => (int) $get('MAIL_SMTP_PORT', 'smtp_port', 465),
        'smtp_user' => (string) $get('MAIL_SMTP_USER', 'smtp_user', 'gie.oasn@gmail.com'),
        'smtp_password' => (string) $get('MAIL_SMTP_PASSWORD', 'smtp_password', ''),
        'allowed_origins' => is_array($origins) ? $origins : array_map('trim', explode(',', $origins)),
    ];
}

function validateContact(mixed $input): array
{
    if (!is_array($input) || array_is_list($input)) {
        throw new InvalidArgumentException('Le message est invalide.');
    }
    $limits = ['name' => 120, 'email' => 254, 'organization' => 160, 'phone' => 40, 'subject' => 100, 'message' => 5000, 'website' => 200];
    $data = [];
    foreach ($limits as $field => $limit) {
        $value = $input[$field] ?? '';
        if (!is_string($value) || !preg_match('//u', $value)) {
            throw new InvalidArgumentException('Un champ du formulaire est invalide.');
        }
        $value = trim($value);
        $length = preg_match_all('/./us', $value);
        if ($length > $limit || ($field !== 'message' && preg_match('/[\r\n\x00]/', $value))) {
            throw new InvalidArgumentException('Un champ du formulaire est trop long ou invalide.');
        }
        $data[$field] = $value;
    }
    if ($data['website'] !== '') {
        throw new InvalidArgumentException('Le message n’a pas pu être envoyé.');
    }
    if ($data['name'] === '' || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Veuillez renseigner votre nom et une adresse e-mail valide.');
    }
    $phoneDigits = preg_replace('/\D/', '', $data['phone']);
    if ($data['phone'] !== '' && (!preg_match('/^\+?[\d\s().-]+$/D', $data['phone']) || strlen($phoneDigits) < 6 || strlen($phoneDigits) > 15)) {
        throw new InvalidArgumentException('Veuillez saisir un numéro de téléphone valide, par exemple +221 77 123 45 67.');
    }
    if (!in_array($data['subject'], [
        'Devenir partenaire', 'Rejoindre le GIE', 'Opportunité d’investissement', 'Demande d’information', 'Autre demande',
    ], true)) {
        throw new InvalidArgumentException('Veuillez choisir un objet dans la liste.');
    }
    if (preg_match_all('/./us', $data['message']) < 10) {
        throw new InvalidArgumentException('Votre message doit contenir au moins 10 caractères.');
    }
    if (!in_array($input['consent'] ?? null, ['on', true, 'true'], true)) {
        throw new InvalidArgumentException('Veuillez accepter l’utilisation de vos informations pour répondre à votre demande.');
    }
    return $data;
}

function allowContactAttempt(string $address): bool
{
    $path = sys_get_temp_dir() . '/gie-contact-' . hash('sha256', __DIR__) . '.json';
    $file = fopen($path, 'c+');
    if (!$file || !flock($file, LOCK_EX)) {
        throw new RuntimeException('Rate limiter unavailable');
    }
    try {
        chmod($path, 0600);
        $now = time();
        $buckets = json_decode(stream_get_contents($file) ?: '{}', true) ?: [];
        $buckets = array_filter($buckets, static fn(array $entry): bool => $entry['expires'] > $now);
        $key = hash('sha256', $address);
        $entry = $buckets[$key] ?? ['count' => 0, 'expires' => $now + 900];
        if ($entry['count'] >= 5 || count($buckets) >= 10000) {
            return false;
        }
        $entry['count']++;
        $buckets[$key] = $entry;
        rewind($file);
        ftruncate($file, 0);
        if (fwrite($file, json_encode($buckets, JSON_THROW_ON_ERROR)) === false) {
            throw new RuntimeException('Rate limiter write failed');
        }
        return true;
    } finally {
        flock($file, LOCK_UN);
        fclose($file);
    }
}
