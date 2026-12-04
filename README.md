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
configurer `FOCUS_WEBSITE_PREVIEW=1` pour les deux entrées PHP. Dans une
installation où la racine web contient `index.php` et l'application se trouve
dans `app/`, le site est accessible à `/` et l'ERP à `/app/`. Dans le dépôt,
sans cette installation, le site reste accessible sur `/index.php/site`.
Les demandes de projet sont consultables dans l'administration ERP (rôle
administrateur), mais **aucune notification email n'est envoyée**. Ne pas
activer cet aperçu sur un serveur public.

Pour tester les pièces jointes, définir `FOCUS_PRIVATE_UPLOAD_DIR` vers un
répertoire existant et accessible en écriture, situé hors de la racine web.
Sans cette configuration, les demandes avec fichier sont refusées. Préserver
les DNS et MX existants.

Le déploiement cPanel place l'ERP dans `/home/focuszez/public_html/app/` et
installe l'entrée publique à `/home/focuszez/public_html/index.php`. Il refuse
de remplacer un `index.php` existant qui n'est pas marqué comme entrée Focus
Group. Il ne modifie pas le `.htaccess` de la racine : avant déploiement,
vérifier la configuration existante, la priorité de `index.php` sur les autres
fichiers d'index, et la prise en charge des URL `/index.php/site/...`. Sauvegarder
la racine avant toute modification manuelle. L'ERP et le site partagent le code,
la base et l'authentification ; le site ne doit être activé qu'après finalisation
et recette.

Les contrôles locaux s'exécutent avec `php tests/website_routing_test.php public`,
`php tests/website_routing_test.php erp`, `php tests/website_project_test.php`
et `php tests/stock_report_test.php`.

To prepare production:

1. Copy `config/database.local.example.php` to `config/database.local.php`
2. Fill in the production database password on the server
3. Use cPanel `Pull or Update from Remote`, then `Deploy HEAD Commit`
