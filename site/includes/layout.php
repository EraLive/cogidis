<?php
/**
 * Gabarit commun : en-tête, menu, barre latérale, pied de page.
 * Le menu est lu dans data/menu.json, les partenaires dans data/partners.json.
 */
declare(strict_types=1);

const SITE_DESC = 'Informatique : vente, maintenance services et conseils (ordinateurs, logiciels et solutions complètes)';
const SLOGAN = "L'informatique sur mesure pour les entreprises et les particuliers";
const ADDRESS = 'Cogidis — 9, rue des vieilles granges, ZAC des Chevries, 78410 Aubergenville';
const PHONE = '01 80 82 60 41';
const PHONE_TEL = '+33180826041';
const FAX = '01 80 82 60 17';
const EMAIL = 'contact@cogidis.com';

const SOCIAL = [
    ['LinkedIn', 'https://www.linkedin.com/company/cogidis/?originalSubdomain=fr', '<path d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 9h4v12H3zM9 9h3.8v1.7h.1c.5-1 1.8-2 3.8-2 4 0 4.8 2.6 4.8 6V21h-4v-5.5c0-1.3 0-3-1.8-3s-2.1 1.4-2.1 2.9V21H9z"/>'],
    ['Facebook', 'https://www.facebook.com/cogidis.sarl', '<path d="M14 8h3V4h-3c-2.8 0-4.5 1.8-4.5 4.6V11H7v4h2.5v7h4v-7h3l.5-4h-3.5V9c0-.6.4-1 1-1z"/>'],
    ['Viadeo', 'https://fr.viadeo.com/fr/company/cogidis', '<path d="M4.5 7.5h3.3l4 9.6 4-9.6h3.3L13.4 21h-3.1z"/><path d="M18.6 2c1.5 1.6 1.8 3.9.7 5.7-.8-.9-2-1.4-3.2-1.4.9-1.3 1.8-2.7 2.5-4.3z"/>'],
];

function e(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

/** URL interne propre, sans extension. */
function url(string $slug = ''): string
{
    $parts = array_map('rawurlencode', explode('/', $slug));
    return BASE . '/' . implode('/', $parts);
}

function asset(string $path): string
{
    $v = @filemtime(dirname(__DIR__) . '/' . $path) ?: 1;
    return BASE . '/' . $path . '?v=' . $v;
}

function load_json(string $name): array
{
    static $cache = [];
    return $cache[$name] ??= json_decode((string) file_get_contents(dirname(__DIR__) . "/data/$name.json"), true) ?? [];
}

function icon(string $name): string
{
    $p = [
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8.1 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.8 2z"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'fax' => '<path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'pin' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'up' => '<path d="m18 15-6-6-6 6"/>',
        'chev' => '<path d="m9 18 6-6-6-6"/>',
        'home' => '<path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
    ][$name] ?? '';
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

function socials(): string
{
    $o = '';
    foreach (SOCIAL as [$n, $u, $svg]) {
        $o .= '<a class="soc" href="' . e($u) . '" target="_blank" rel="noopener" aria-label="' . $n . '"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">' . $svg . '</svg></a>';
    }
    return $o;
}

/** Logo Cogidis : grand « C » métallisé + « ogidis ». $light = version pour fond sombre. */
function logo(bool $light = false): string
{
    $id = $light ? 'lcl' : 'lcd';
    $stops = $light
        ? ['#ffffff', '#a9d3d5', '#3f8a8e', '#5fa3a6', '#cfe9ea']
        : ['#c2dcdd', '#5e9497', '#0d4a4e', '#1f6a6e', '#9fcdcf'];
    $text = $light ? '#ffffff' : '#17222c';
    return '<svg class="logo" viewBox="0 0 170 56" role="img" aria-label="Cogidis"><defs>'
        . '<linearGradient id="' . $id . '" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0" stop-color="' . $stops[0] . '"/><stop offset=".34" stop-color="' . $stops[1] . '"/>'
        . '<stop offset=".5" stop-color="' . $stops[2] . '"/><stop offset=".64" stop-color="' . $stops[3] . '"/>'
        . '<stop offset="1" stop-color="' . $stops[4] . '"/></linearGradient></defs>'
        . '<path d="M39.5 13.6 A17.8 17.8 0 1 0 39.5 40.4" fill="none" stroke="url(#' . $id . ')" stroke-width="11"/>'
        . '<text x="46" y="50" font-family="Montserrat, \'Segoe UI\', Arial, sans-serif" font-weight="800" font-size="35" letter-spacing="-0.5" fill="' . $text . '">ogidis</text>'
        . '</svg>';
}

/* ------------------------------------------------------------ menu */
function item_href(array $it): string
{
    return isset($it['path']) ? url($it['path']) : e($it['url'] ?? '#');
}

function is_active(array $it, string $cur): bool
{
    if ($cur === '' || $cur === '404') {
        return false;
    }
    if (isset($it['path']) && $it['path'] === $cur) {
        return true;
    }
    foreach ($it['children'] as $c) {
        if (is_active($c, $cur)) {
            return true;
        }
    }
    return false;
}

function cls(array $names): string
{
    $names = array_filter($names);
    return $names ? ' class="' . implode(' ', $names) . '"' : '';
}

function render_menu(string $cur): string
{
    $o = '';
    foreach (load_json('menu') as $top) {
        $act = is_active($top, $cur) ? 'is-active' : '';
        $t = e($top['title']);
        if (!$top['children']) {
            $o .= '<li' . cls(['nav-item', $act]) . '><a href="' . item_href($top) . '">' . $t . '</a></li>';
            continue;
        }
        $o .= '<li' . cls(['nav-item', 'has-sub', $act]) . '><a href="' . item_href($top) . '">' . $t . '</a>'
            . '<button class="sub-toggle" aria-label="Ouvrir le sous-menu ' . $t . '" aria-expanded="false"></button>'
            . '<div class="dropdown"><ul>';
        foreach ($top['children'] as $c) {
            $ca = is_active($c, $cur) ? 'is-active' : '';
            if ($c['children']) {
                $o .= '<li' . cls(['has-sub3', $ca]) . '><a href="' . item_href($c) . '">' . e($c['title']) . '</a><ul class="sub3">';
                foreach ($c['children'] as $g) {
                    $o .= '<li' . cls([is_active($g, $cur) ? 'is-active' : '']) . '><a href="' . item_href($g) . '">' . e($g['title']) . '</a></li>';
                }
                $o .= '</ul></li>';
            } else {
                $o .= '<li' . cls([$ca]) . '><a href="' . item_href($c) . '">' . e($c['title']) . '</a></li>';
            }
        }
        $o .= '</ul></div></li>';
    }
    return $o;
}

/* ------------------------------------------------------------ blocs */
function contact_card(): string
{
    return '<div class="side-card contact-card"><h3>Contact</h3>'
        . '<a class="cc-line" href="mailto:' . EMAIL . '"><span class="cc-ic">' . icon('mail') . '</span><strong>' . EMAIL . '</strong></a>'
        . '<a class="cc-line" href="tel:' . PHONE_TEL . '"><span class="cc-ic">' . icon('phone') . '</span><strong>' . PHONE . '</strong></a>'
        . '<div class="cc-line"><span class="cc-ic">' . icon('fax') . '</span><strong>' . FAX . '</strong></div>'
        . '<p class="cc-soc-title">Retrouvez nous aussi sur Facebook, LinkedIn &amp; Viadeo :</p>'
        . '<div class="cc-soc">' . socials() . '</div></div>';
}

function partner_items(): string
{
    $o = '';
    foreach (load_json('partners') as $p) {
        $img = '<img src="' . e(BASE . $p['img']) . '" alt="' . e($p['alt']) . '" loading="lazy">';
        $o .= $p['link']
            ? '<a href="' . e($p['link']) . '" target="_blank" rel="noopener" title="' . e($p['alt']) . '">' . $img . '</a>'
            : '<span title="' . e($p['alt']) . '">' . $img . '</span>';
    }
    return $o;
}

function subnav(string $cur): string
{
    foreach (load_json('menu') as $top) {
        if (!$top['children'] || !is_active($top, $cur)) {
            continue;
        }
        $o = '<div class="side-card subnav"><h3><a href="' . item_href($top) . '">' . e($top['title']) . '</a></h3><ul>';
        foreach ($top['children'] as $c) {
            $o .= '<li' . cls([is_active($c, $cur) ? 'is-active' : '']) . '><a href="' . item_href($c) . '">' . e($c['title']) . '</a>';
            if ($c['children'] && is_active($c, $cur)) {
                $o .= '<ul>';
                foreach ($c['children'] as $g) {
                    $o .= '<li' . cls([is_active($g, $cur) ? 'is-active' : '']) . '><a href="' . item_href($g) . '">' . e($g['title']) . '</a></li>';
                }
                $o .= '</ul>';
            }
            $o .= '</li>';
        }
        return $o . '</ul></div>';
    }
    return '';
}

function breadcrumb(array $crumbs): string
{
    $items = [];
    foreach ($crumbs as [$name, $target]) {
        $items[] = $target === null
            ? '<span aria-current="page">' . e($name) . '</span>'
            : '<a href="' . url($target) . '">' . e($name) . '</a>';
    }
    return '<nav class="crumbs" aria-label="Fil de navigation">' . icon('home')
        . implode('<span class="sep">' . icon('chev') . '</span>', $items) . '</nav>';
}

function footer_cols(): string
{
    $o = '';
    foreach (load_json('menu') as $top) {
        if (!$top['children']) {
            continue;
        }
        $o .= '<div class="f-col"><h4><a href="' . item_href($top) . '">' . e($top['title']) . '</a></h4><ul>';
        foreach (array_slice($top['children'], 0, 9) as $c) {
            $o .= '<li><a href="' . item_href($c) . '">' . e($c['title']) . '</a></li>';
        }
        $o .= '</ul></div>';
    }
    return $o;
}

/* ------------------------------------------------------------ page complète */
function render_page(string $slug, array $page): void
{
    $content = str_replace(
        ['{{BASE}}', '{{CONTACT_CARD}}', '{{PARTNERS}}'],
        [BASE, contact_card(), partner_items()],
        $page['content']
    );
    $isHome = ($page['layout'] ?? '') === 'home';
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page['title']) ?></title>
<?php if (!empty($page['description'])): ?><meta name="description" content="<?= e($page['description']) ?>">
<?php endif; ?>
<meta name="author" content="Cogidis">
<?php if (defined('STATIC_EXPORT')): ?><meta name="robots" content="noindex, nofollow">
<?php endif; ?>
<meta name="theme-color" content="#1F4E79">
<link rel="icon" href="<?= BASE ?>/assets/img/favicon.svg" type="image/svg+xml">
<link rel="alternate icon" href="<?= BASE ?>/assets/img/favicon.ico">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('assets/style.css') ?>">
<script>window.SITE_ROOT = <?= json_encode(BASE . '/') ?>;</script>
<script type="speculationrules">
<?= json_encode(['prerender' => [['where' => ['and' => [['href_matches' => BASE . '/*'], ['not' => ['href_matches' => BASE . '/*.*']]]], 'eagerness' => 'moderate']]], JSON_UNESCAPED_SLASHES) ?>

</script>
</head>
<body<?= $isHome ? ' class="home"' : '' ?>>
<a class="skip" href="#main">Aller au contenu</a>
<div class="topbar">
  <div class="wrap topbar-in">
    <div class="topbar-contact">
      <a href="tel:<?= PHONE_TEL ?>"><?= icon('phone') ?><span><?= PHONE ?></span></a>
      <a href="mailto:<?= EMAIL ?>"><?= icon('mail') ?><span><?= EMAIL ?></span></a>
      <span class="hide-sm"><?= icon('pin') ?><span>78410 Aubergenville</span></span>
    </div>
    <div class="topbar-soc"><?= socials() ?></div>
  </div>
</div>
<header class="site-header" id="top">
  <div class="wrap header-in">
    <a class="brand" href="<?= url() ?>"><?= logo() ?></a>
    <nav class="main-nav" aria-label="Navigation principale">
      <ul class="nav-list"><?= render_menu($slug) ?></ul>
    </nav>
    <div class="header-actions">
      <button class="icon-btn search-open" aria-label="Recherche"><?= icon('search') ?></button>
      <button class="burger" aria-label="Basculer la navigation" aria-expanded="false"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>
<div class="search-modal" hidden>
  <div class="search-box" role="dialog" aria-label="Recherche">
    <div class="search-field"><?= icon('search') ?><input type="search" placeholder="Recherche..." aria-label="Rechercher" autocomplete="off"><button class="search-close" aria-label="Fermer">Échap</button></div>
    <ul class="search-results"></ul>
  </div>
</div>

<main id="main">
<?php if ($isHome): ?>
<?= $content ?>
<?php else: ?>
<section class="page-hero">
  <div class="wrap">
    <?= breadcrumb($page['crumbs'] ?? []) ?>
    <?php if (!empty($page['section'])): ?><p class="eyebrow"><?= e($page['section']) ?></p><?php endif; ?>
    <h1><?= str_replace('{{BASE}}', BASE, $page['hero']) ?></h1>
  </div>
</section>
<div class="wrap page-grid">
  <article class="content card">
<?= $content ?>
  </article>
  <aside class="sidebar">
    <?= subnav($slug) ?>
    <?= contact_card() ?>
    <div class="side-card partners-card"><h3>Partenaires</h3><div class="partner-grid"><?= partner_items() ?></div></div>
  </aside>
</div>
<?php endif; ?>
</main>

<footer class="site-footer">
  <div class="wrap footer-top">
    <div class="f-brand">
      <a class="brand brand-light" href="<?= url() ?>"><?= logo(true) ?></a>
      <p><?= e(SLOGAN) ?></p>
      <p class="f-desc"><?= e(SITE_DESC) ?></p>
      <address>
        <span><?= icon('pin') ?> <?= e(ADDRESS) ?></span>
        <a href="tel:<?= PHONE_TEL ?>"><?= icon('phone') ?> <?= PHONE ?></a>
        <span><?= icon('fax') ?> <?= FAX ?></span>
        <a href="mailto:<?= EMAIL ?>"><?= icon('mail') ?> <?= EMAIL ?></a>
      </address>
      <div class="f-soc"><?= socials() ?></div>
    </div>
    <div class="f-cols"><?= footer_cols() ?></div>
  </div>
  <div class="footer-bottom">
    <div class="wrap fb-in">
      <p>&copy; <?= date('Y') ?> Cogidis</p>
      <p class="fb-links"><a href="<?= url('societe/mentions-legales') ?>">Mentions légales</a><a href="<?= url('societe/conditions-generales') ?>">Conditions générales</a><a href="<?= url('contact/plan-d-acces') ?>">Plan d'accès</a></p>
    </div>
  </div>
</footer>
<a href="#top" class="back-top" aria-label="Haut de page"><?= icon('up') ?></a>
<script src="<?= asset('assets/search-index.js') ?>"></script>
<script src="<?= asset('assets/app.js') ?>"></script>
</body>
</html>
<?php
}
