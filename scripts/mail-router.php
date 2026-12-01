<?php
// Routeur du serveur PHP local : aucun fichier privé ne doit être exposé.
if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) !== '/api/contact.php') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/public/api/contact.php';
