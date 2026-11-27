<?php
/**
 * Export statique du site (pour GitHub Pages ou tout hébergement sans PHP).
 * Usage : php build/export.php <chemin_de_base> <dossier_sortie>
 *   ex.  php build/export.php /cogidis docs
 * Chaque page devient <slug>/index.html → adresses sans extension (/services/reseau/).
 */
declare(strict_types=1);

$base = rtrim($argv[1] ?? '', '/');
$out = rtrim($argv[2] ?? 'docs', '/\\');
define('BASE', $base);
define('STATIC_EXPORT', true);

$site = dirname(__DIR__) . '/site';
require $site . '/includes/layout.php';

function rrmdir(string $d): void
{
    if (!is_dir($d)) return;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    }
    rmdir($d);
}

function copy_dir(string $from, string $to): void
{
    @mkdir($to, 0777, true);
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $f) {
        $dest = $to . '/' . substr($f->getPathname(), strlen($from) + 1);
        $f->isDir() ? @mkdir($dest, 0777, true) : copy($f->getPathname(), $dest);
    }
}

function write_page(string $out, string $slug, array $page, string $file = 'index.html'): void
{
    ob_start();
    render_page($slug, $page);
    $html = ob_get_clean();
    $dir = $out . ($slug === '' || $slug === '404' ? '' : '/' . $slug);
    @mkdir($dir, 0777, true);
    file_put_contents($dir . '/' . $file, $html);
}

rrmdir($out);
mkdir($out, 0777, true);

$n = 0;
$pagesDir = $site . '/pages';
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pagesDir, FilesystemIterator::SKIP_DOTS)) as $f) {
    if ($f->getExtension() !== 'php') continue;
    $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($pagesDir) + 1, -4));
    $slug = $rel === 'accueil' ? '' : $rel;
    $page = require $f->getPathname();
    write_page($out, $slug, $page);
    $n++;
}

write_page($out, '404', [
    'title' => 'Page introuvable — Cogidis',
    'description' => '',
    'hero' => 'Page introuvable',
    'section' => '',
    'crumbs' => [['Accueil', ''], ['Page introuvable', null]],
    'content' => '<p>La page demandée n\'existe pas ou a été déplacée.</p><p><a href="{{BASE}}/">Accueil</a> · <a href="{{BASE}}/contact">Contact</a></p>',
], '404.html');

copy_dir($site . '/assets', $out . '/assets');
copy_dir($site . '/images', $out . '/images');
file_put_contents($out . '/.nojekyll', '');
file_put_contents($out . '/robots.txt', "User-agent: *\nDisallow: /\n");

echo "$n pages exportées dans $out (base « " . ($base ?: '/') . " »)\n";
