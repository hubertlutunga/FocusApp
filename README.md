# FocusApp

## Deployment notes

This project loads `config/database.local.php` first when it exists.
Keep that file only on the server and out of Git.

The stock report Excel export requires the PHP ZIP extension (`ZipArchive`).

## Ressources humaines et paie

Le module RH est réservé aux administrateurs de l'ERP. Avant déploiement,
effectuer une sauvegarde et vérifier sur une copie de la base que le suivi des
dépenses et règlements est déjà présent (migration
`database/migrations/20260411_expense_credit.sql`, ou schéma récent).
Appliquer **une seule fois** `database/migrations/20261207_human_resources.sql`
sur la base ERP cible, avant d'ouvrir le module. Ne pas exécuter
`database/schema.sql` en production : il supprime les tables existantes.
La migration n'est pas appliquée automatiquement par le déploiement cPanel.

La paie est mensuelle en USD. Les primes et retenues sont saisies manuellement ;
aucune cotisation, impôt, règle de congé ni conformité légale RDC n'est calculé
automatiquement. Faire contrôler les montants et bulletins par un professionnel
compétent avant utilisation. Un seul bulletin par agent et par mois est admis.
Un brouillon peut être supprimé puis recréé ; un bulletin validé non payé peut
être remis en brouillon. Un bulletin payé n'est ni modifiable ni annulable dans
ce module : tout correctif exige une procédure comptable séparée.

Le paiement intégral d'un bulletin validé crée une dépense et un règlement ERP
dans la même transaction. Les détails individuels de paie et les dépenses liées
sont masqués aux non-administrateurs ; les totaux comptables les incluent
toujours et peuvent permettre des déductions indirectes. Les avances, prêts et
remboursements sont uniquement suivis à titre administratif : ils ne créent pas
d'écriture comptable et ne sont pas déduits automatiquement de la paie.
Il n'y a pas de paiement partiel ni de gestion documentaire des contrats.

Les tests `tests/human_resources_test.php` nécessitent un serveur MySQL **isolé**,
un schéma jetable nommé `focus_hr_test`, le schéma ERP récent et la migration RH.
Définir `HR_TEST_DATABASE=focus_hr_test` et `HR_TEST_SOCKET` vers le socket du
serveur de test avant exécution. Ces tests écrivent dans la base et y créent un
trigger temporaire : ne jamais les lancer sur une base partagée ou de production.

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
