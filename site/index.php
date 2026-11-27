<?php
/**
 * Cogidis — contrôleur frontal.
 * Toutes les URL (sans extension) arrivent ici : /services/reseau/administration-systemes-et-reseaux
 * et sont associées au fichier pages/services/reseau/administration-systemes-et-reseaux.php
 */
declare(strict_types=1);

require __DIR__ . '/includes/layout.php';

// Chemin de base (vide à la racine du domaine, "/cogidis" si le site est dans un sous-dossier)
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'router.php') {
    $base = '';
}
define('BASE', $base);

$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if (BASE !== '' && str_starts_with($uri, BASE)) {
    $uri = substr($uri, strlen(BASE));
}
$path = trim($uri, '/');

// Anciennes adresses (.html, index.php) → adresse propre, redirection permanente
if ($path === 'index.php' || $path === 'index.html' || str_ends_with($path, '.html') || str_ends_with($path, '.php') || str_ends_with($uri, '/') && $path !== '') {
    $clean = preg_replace('/(^index\.(php|html)$|\.(html|php)$)/', '', $path);
    $qs = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
    header('Location: ' . BASE . '/' . $clean . $qs, true, 301);
    exit;
}

$slug = $path;
$page = null;
if ($slug === '' || preg_match('#^[a-z0-9][a-z0-9\-]*(/[a-z0-9][a-z0-9\-]*)*$#', $slug)) {
    $file = __DIR__ . '/pages/' . ($slug === '' ? 'accueil' : $slug) . '.php';
    if (is_file($file)) {
        $page = require $file;
    }
}

if ($page === null) {
    http_response_code(404);
    $slug = '404';
    $page = [
        'title' => 'Page introuvable — Cogidis',
        'description' => '',
        'hero' => 'Page introuvable',
        'section' => '',
        'crumbs' => [['Accueil', ''], ['Page introuvable', null]],
        'content' => '<p>La page demandée n\'existe pas ou a été déplacée.</p><p><a href="{{BASE}}/">Accueil</a> · <a href="{{BASE}}/contact">Contact</a></p>',
    ];
}

render_page($slug, $page);
