<?php
/**
 * Routeur pour le serveur PHP intégré (développement local) :
 *   php -S localhost:8080 router.php
 * En production (Apache), c'est le fichier .htaccess qui joue ce rôle.
 */
$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

if (preg_match('#^/(pages|includes|data|build)(/|$)#', $path)) {
    http_response_code(403);
    exit('Accès interdit');
}

$file = __DIR__ . $path;
if ($path !== '/' && is_file($file) && !str_ends_with($path, '.php')) {
    return false; // fichier statique (css, js, images…)
}

require __DIR__ . '/index.php';
