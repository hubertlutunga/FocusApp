# FocusApp

## Deployment notes

This project loads `config/database.local.php` first when it exists.
Keep that file only on the server and out of Git.

The stock report Excel export requires the PHP ZIP extension (`ZipArchive`).

## Site Focus Group — aperçu en développement

Le site intégré est **incomplet et ne doit pas être publié en production** : le
catalogue, les réalisations administrables, les devis, le parcours Starlink, les
notifications, les autorisations par dossier, la limitation des abus, le wizard
et plusieurs éléments de sécurité et de recette restent à réaliser. Le cahier
des charges PDF mentionné dans le prompt n'était pas présent dans le dépôt.

Pour un aperçu isolé uniquement, exécuter la migration
`database/migrations/20261204_website_projects.sql` sur une base de test, puis
configurer `FOCUS_WEBSITE_PREVIEW=1`. Le site est accessible sur `/index.php/site`
et les demandes de projet via l'administration ERP (rôle administrateur). Les
demandes sont enregistrées, mais **aucune notification email n'est envoyée**.
Ne pas activer cet aperçu sur un serveur public.

Pour tester les pièces jointes, définir `FOCUS_PRIVATE_UPLOAD_DIR` vers un
répertoire existant et accessible en écriture, situé hors de la racine web.
Sans cette configuration, les demandes avec fichier sont refusées. Activer
`FOCUS_WEBSITE_HOME=1` en plus de l'aperçu remplace l'accueil ERP uniquement
pour les hôtes `focusgroup.cd` et `www.focusgroup.cd` ; ne pas l'activer avant
la fin du développement et de la recette. Préserver les DNS et MX existants.

Les contrôles locaux s'exécutent avec `php tests/website_project_test.php` et
`php tests/stock_report_test.php`.

To prepare production:

1. Copy `config/database.local.example.php` to `config/database.local.php`
2. Fill in the production database password on the server
3. Use cPanel `Pull or Update from Remote`, then `Deploy HEAD Commit`
