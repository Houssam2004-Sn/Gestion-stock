# Gestock 4.1 : déploiement XAMPP

## Prérequis et accès

PHP 8 avec pdo_mysql, mbstring, sessions et PDO ; Apache 2.4 ; MySQL 8.0.16+ ou MariaDB 10.6.1+ ; InnoDB. La connexion est obligatoire sur toutes les pages métier. Aucune opération de stock n'est effectuée dans le navigateur. Le document index.html est un support de distribution à garder hors de htdocs, pas une application de stock hors session.

L'utilisateur peut consulter les articles, ajouter une entrée, délivrer une quantité disponible et imprimer ses bons. L'administrateur peut aussi corriger ou supprimer articles et sorties, exporter les sorties, gérer les comptes et consulter le journal. Les autorisations sont contrôlées dans chaque traitement PHP. Une adresse privée de page n'est jamais une mesure de sécurité.

## 1. Fichiers à retirer de l'ancienne version

Sauvegarder la base et C:\xampp\htdocs\stock\ dans un emplacement hors du web. Valider la restauration. Préparer la nouvelle arborescence dans un dossier propre plutôt que de superposer deux versions.

Retirer l'ancien journal.php à la racine : il est remplacé par admin\journal.php. Retirer l'ancien index.html autonome et mise_a_jour.sql (ce script supprimait les comptes). Retirer, si présents, setup_admin.php, migration_acces.sql, les anciens correctifs, les copies de sauvegarde et tout ancien endpoint d'écriture. Remplacer les autres fichiers par leur version complète. Ne pas supprimer les tables avant la migration. Ne pas supprimer le nouveau dossier admin\, le nouveau auth.php, login.php ni logout.php.

## 2. Arborescence à installer

C:\xampp\htdocs\stock\
  .htaccess
  config.php
  auth.php
  header.php
  footer.php
  login.php
  logout.php
  setup_users.php
  index.php
  articles.php
  article_view.php
  article_form.php
  sortie.php
  bon_sortie.php
  delete.php
  export.php
  compte.php
  admin\index.php
  admin\utilisateurs.php
  admin\journal.php
  assets\css\style.css
  assets\css\connexion.css
  assets\js\app.js
  assets\js\charts.js
  assets\img\entrepot.svg
  outils\verifier_livraison.php
  outils\installer_assets.ps1

Fichiers d'installation à garder hors de la racine web après usage : schema.sql, migration_v3_v4.sql, LISEZ-MOI.md. Ne pas publier le lecteur index.html ni ses sources à côté de données réelles. DirectoryIndex pointe uniquement sur index.php. Le .htaccess désactive l'indexation et interdit l'accès direct aux inclusions, sauvegardes, documents SQL et au marqueur d'initialisation. Si AllowOverride est désactivé, reprendre les règles dans l'hôte virtuel.

## 3. Choisir exactement un script SQL

Base neuve : exécuter schema.sql dans phpMyAdmin sur une base neuve uniquement. Il crée les structures, sans comptes, articles, fournisseurs, bénéficiaires ni sorties d'exemple.

Base Gestock 3.0 existante : ne pas exécuter schema.sql. Suspendre TOUTES les écritures (modifier temporairement l'accès au site en laissant phpMyAdmin disponible sur la boucle locale). Sauvegarder l'intégralité de la base, y compris les métadonnées. Exécuter migration_v3_v4.sql avec un compte de maintenance disposant des droits CREATE ROUTINE, EXECUTE, ALTER, CREATE, INSERT, SELECT et RENAME appropriés.

La procédure valide les colonnes attendues et refuse une seconde conversion. Elle crée des tables de préparation, conserve références, observations, dates, quantités initiales et identifiants, et transforme chaque article dont date_sortie n'est pas NULL en une sortie de sa quantité intégrale. Pour ces mouvements, l'auteur reste NULL : aucune identité n'est inventée. Le numéro de sortie reprend l'ancien id article. Le created_at de l'ancienne ligne est conservé comme horodatage importé, sans prétendre connaître l'heure historique de délivrance.

La migration SQL ne lit que MySQL. Si un ancien fichier HTML autonome a servi à des saisies dans un navigateur, les sauvegarder séparément avec son export avant de retirer cette version. Aucun stockage de navigateur n'est lu, effacé ou importé par Gestock 4.0.

Le mode d'acquisition est converti en VARCHAR(150). Le nombre d'articles, de mouvements repris et d'événements est contrôlé avant le retrait des deux colonnes de la table préparée et la bascule groupée par RENAME TABLE. Le journal ancien reste intact ; ses lignes historiques n'ont pas d'auteur attribué dans le nouveau journal. Si vous mettez à jour une version 4.0, la base est déjà compatible : ne pas relancer cette migration. Supprimer l'ancienne fiche article.php après remplacement par article_view.php.

Les tables articles_archive_v3 et journal_archive_v3 restent en base, notamment pour conserver les bénéficiaires qui avaient été saisis sans sortie. Elles ne sont ni affichées ni écrites par l'application. Conserver une sauvegarde indépendante ; ne retirer les archives qu'après recette. En cas d'incohérence (sortie ancienne de quantité nulle, bénéficiaire manquant, date impossible), la procédure s'arrête au lieu de fabriquer des valeurs. Les DDL ne sont pas une transaction annulable : ne pas désactiver FOREIGN_KEY_CHECKS et ne pas relancer aveuglément. Restaurer la sauvegarde ou diagnostiquer les tables de préparation avant toute reprise.

## 4. Configurer PHP et les ressources locales

config.php : DB_HOST=localhost, DB_PORT=3306, DB_NAME=gestion_stock, DB_USER=root, DB_PASS vide, BASE_URL=/stock, FUSEAU_HORAIRE=Africa/Casablanca. La connexion PDO applique aussi le décalage horaire courant de Casablanca à MySQL. Les identifiants de MySQL ne sont pas les identifiants de Gestock. Utiliser de préférence un compte MySQL limité à SELECT, INSERT, UPDATE, DELETE sur la base pour le fonctionnement quotidien.

Conserver les distributions locales déjà installées de Bootstrap 5 et Bootstrap Icons. Sinon télécharger la distribution compilée depuis https://getbootstrap.com/docs/5.3/getting-started/download/ et les icônes depuis https://github.com/twbs/icons/releases. Les bibliothèques tierces sont à installer séparément avec leurs licences.

Alternative Windows : exécuter .\outils\installer_assets.ps1 depuis une console PowerShell, avec Internet pour cette seule étape. Le script récupère les archives officielles épinglées et copie uniquement les CSS, le bundle JavaScript, les polices et les licences dans les dossiers ci-dessous. Utiliser -WhatIf pour contrôler la destination avant copie. Aucun téléchargement n'est effectué par l'application PHP pendant son utilisation.

  assets\bootstrap\css\bootstrap.min.css
  assets\bootstrap\js\bootstrap.bundle.min.js
  assets\bootstrap-icons\font\bootstrap-icons.min.css
  assets\bootstrap-icons\font\fonts\bootstrap-icons.woff2
  assets\bootstrap-icons\font\fonts\bootstrap-icons.woff

Garder le dossier fonts/ au même niveau que bootstrap-icons.min.css. Aucun CDN n'est utilisé par les pages PHP. Démarrer Apache et MySQL, puis vérifier pdo_mysql et mbstring dans php.ini. Garder display_errors=Off et log_errors=On.

## 5. Initialiser les deux comptes demandés

Sur le PC serveur, avant tout VPN ou proxy, ouvrir http://localhost/stock/setup_users.php. Cliquer sur la création des comptes. Le script utilise un verrou et un marqueur .gestock-initialise ; il n'écrase aucun mot de passe existant. En l'absence de comptes existants, il ajoute uniquement :

  admin / Admin@1234 : administrateur
  agent / 1234 : utilisateur

Supprimer physiquement setup_users.php après la réussite. Conserver le marqueur. Ne jamais autoriser l'initialisation par un proxy présentant une adresse en boucle locale. Remplacer les deux mots de passe initiaux dans Mon compte avant la mise en réseau. Les mots de passe uniquement numériques sont acceptés (4 caractères minimum, 72 octets maximum). Le nom reste une chaîne ; les zéros initiaux d'un nom ou d'un mot de passe ne sont pas supprimés.

Ouvrir http://localhost/stock/ : la première page sans session est login.php. Un agent n'a aucun lien d'administration. Un accès direct à une opération réservée est refusé ou ramené au tableau de bord avant mutation. Chaque POST nécessite un jeton CSRF ; une suppression nécessite également une confirmation. Après cinq échecs, le compte demandé et l'adresse source sont bloqués pendant quinze minutes. Une session inactive expire après trente minutes. Un changement de mot de passe ou une suppression de compte invalide les autres sessions lors de leur prochaine requête.

## 6. Règles de stock et contrôles

L'outil facultatif outils/verifier_livraison.php est réservé à la ligne de commande. Depuis une copie complète du projet, exécuter C:\xampp\php\php.exe outils\verifier_livraison.php. Il vérifie la présence des fichiers, l'encodage, la syntaxe PHP avec TOKEN_PARSE et les inclusions de protection, sans exécuter les pages ni écrire en base. Ce contrôle ne remplace pas les essais d'intégration.

Pour regrouper tous les codes complets dans un seul document consultable hors ligne, ajouter en argument le chemin d'un nouveau fichier HTML hors de htdocs : C:\xampp\php\php.exe outils\verifier_livraison.php C:\livraisons\Gestock-4.html. Le dossier de destination doit exister. Utiliser uniquement les sources d'origine avant personnalisation des paramètres confidentiels. Ce lecteur permet de copier chaque fichier ou de télécharger une archive de la même version ; il ne fournit aucun accès aux données métier.

Reste = quantité initiale - somme de toutes les sorties de l'article. Le statut n'est jamais saisi : En stock pour un reste positif, Épuisé pour zéro. Chaque sortie concerne un seul bénéficiaire et possède son propre bon. Le formulaire d'acquisition est libre (1 à 150 caractères). Les suggestions Bon de commande N° et Marché N° ne sont pas obligatoires. La répartition du tableau de bord distingue les préfixes Bon et Marché, et la catégorie Autre.

La ligne article est toujours verrouillée avant la lecture verrouillée de ses mouvements. L'ajout d'une sortie, sa correction, sa suppression et les modifications d'article suivent le même ordre. Une correction ne peut pas donner un cumul supérieur à la quantité initiale ; une quantité initiale ne peut pas être abaissée sous le cumul sorti. Une fiche périmée est refusée. L'événement de journal et la mutation sont validés ensemble, ou annulés ensemble.

Un bon porte la référence BS-année-id_de_sortie. Le total avant le bon et le cumul après le bon suivent l'ordre d'enregistrement des sorties (id), et non une date pouvant être antidatée. Une nouvelle sortie ne change donc pas le reste affiché sur un bon antérieur. Les corrections et suppressions administratives d'anciens mouvements recalculent les cumuls et sont tracées. La liste affiche le reste actuel. Le CSV contient une ligne par sortie, le reste après cette sortie et le reste actuel, avec BOM UTF-8 et séparateur point-virgule. Un article jamais délivré n'ajoute pas de ligne de sortie artificielle.

Sur une copie de la base, contrôler le nombre d'articles, le total initial, le nombre d'anciennes lignes sorties et les identifiants du journal avant/après. Vérifier les sorties successives, le refus d'une quantité excessive, une sortie concurrente depuis deux navigateurs, les corrections autorisées, la réimpression A4 et les permissions d'un agent. Un POST sans CSRF doit être rejeté, un GET sur delete.php ne doit rien supprimer. Ne pas faire ces essais avec des données de production.

## 7. Accès distant

Laisser le serveur allumé. Les collègues utilisent l'adresse privée du serveur via Tailscale et leur compte individuel, jamais localhost sur leur propre poste. Restreindre le port Apache aux postes autorisés par le VPN ; ne pas exposer MySQL, phpMyAdmin ou le tableau de bord XAMPP. En hébergement, utiliser HTTPS et une base dédiée. Si TLS est terminé par un proxy de confiance, fixer FORCE_SECURE_COOKIE=true et bloquer le backend HTTP direct. Les cookies de session sont HttpOnly, SameSite=Lax et Secure sous HTTPS.