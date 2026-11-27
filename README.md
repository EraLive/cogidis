# Cogidis — refonte graphique (démo)

Maquette de refonte du site www.cogidis.com : mêmes textes, menus et pages, nouveau design.

- **Démo en ligne** : version statique dans `docs/` (GitHub Pages)
- **Site PHP** : `site/` — adresses sans extension (`/services/reseau`), gabarit dans `site/includes/layout.php`, une page par fichier dans `site/pages/`

## Lancer en local
Double-cliquer sur `lancer-site.bat` (PHP de XAMPP), puis ouvrir http://localhost:8080

## Mettre à jour la démo GitHub Pages
```
php build/export.php /cogidis docs
```
(sous Git Bash : `MSYS_NO_PATHCONV=1 php build/export.php /cogidis docs`)
