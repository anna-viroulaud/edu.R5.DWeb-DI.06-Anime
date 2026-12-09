# AniWiki

AniWiki est une application web communautaire autour des animes. Elle permet de consulter un catalogue, de partager des avis et de suivre les séries que l'on souhaite regarder, que l'on regarde ou que l'on a terminées.

## Ce que fait l'application et ses fonctionnalités

- **Accueil et catalogue** : découverte des dernières fiches ajoutées et consultation du catalogue.
- **Recherche par filtres** : filtrage des animes par genre, studio et année de sortie.
- **Fiches détaillées** : affiches, synopsis, studio, année, nombre d'épisodes, genres et avis de la communauté.
- **Comptes membres** : création de compte, connexion et profil personnel.
- **Contribution au catalogue** : un membre connecté peut ajouter une fiche et modifier ou masquer les fiches qu'il a créées.
- **Notes et avis** : les membres connectés peuvent noter un anime de 1 à 5 et laisser un commentaire. La fiche affiche la moyenne des notes.
- **Suivi personnel** : ajout d'un anime à sa liste avec le statut « À voir », « En cours » ou « Terminé », ainsi que le nombre d'épisodes vus.
- **Import depuis AniList** : import de fiches d'animes à partir de l'API GraphQL d'AniList.
- **Administration** : interface EasyAdmin à l'adresse `/admin` pour gérer le catalogue, les genres, les studios, les avis, les suivis et les utilisateurs. Un compte avec le rôle administrateur est requis.
- **API en lecture seule** : API Platform expose les collections et fiches d'animes en JSON/JSON-LD, notamment via `/api/animes`.

## Stack technique

- **PHP 8.5** et **Symfony 8.1** pour l'application et ses commandes.
- **Twig** pour le rendu des pages.
- **MySQL 8** avec **Doctrine ORM** et **Doctrine Migrations** pour la persistance des données.
- **API Platform** pour l'API JSON/JSON-LD.
- **EasyAdmin** pour l'interface d'administration.
- **Docker Compose** pour lancer l'application et la base de données.
- **FrankenPHP** et **Caddy** pour servir l'application, avec HTTPS en développement.
- **AniList GraphQL API** comme source externe pour l'import des animes.

## Lancer le projet en local

### Prérequis

- Docker avec Docker Compose v2.
- Git.

### Configuration et secrets

Le fichier `.env` fourni contient des valeurs de développement et des placeholders, pas de secrets de production. Pour vos paramètres locaux propres à Symfony, utilisez `.env.local` (ignoré par Git). Ne publiez jamais de mot de passe, de clé ou de secret de production dans le dépôt.

### Installation

Clonez le dépôt puis démarrez les conteneurs depuis le dossier du projet :

```bash
git clone https://github.com/anna-viroulaud/R5.DWeb-DI.06-Anime.git
cd R5.DWeb-DI.06-Anime
docker compose up --build --wait
```

Au premier lancement, appliquez les migrations de la base de données :

```bash
docker compose exec php bin/console doctrine:migrations:migrate --no-interaction
```

Ouvrez ensuite [https://localhost](https://localhost). Le navigateur peut demander d'accepter le certificat HTTPS local.

Pour arrêter les conteneurs sans supprimer les données de la base :

```bash
docker compose down
```

### Importer des animes

Après le démarrage des services et l'application des migrations, lancez l'import par défaut. Il récupère une page de 25 animes depuis AniList ; aucune clé d'API n'est nécessaire.

```bash
docker compose exec php bin/console app:import-anime
```

Pour importer davantage de pages ou rechercher un titre :

```bash
docker compose exec php bin/console app:import-anime --pages=4
docker compose exec php bin/console app:import-anime --search=naruto
```

### Créer un compte administrateur

Créez d'abord un compte normal avec le formulaire d'inscription ([https://localhost/register](https://localhost/register)), puis donnez-lui le rôle administrateur (remplacez l'adresse par celle du compte) :

```bash
docker compose exec php bin/console dbal:run-sql "UPDATE \`user\` SET roles = '[\"ROLE_ADMIN\"]' WHERE email = 'votre@email.fr'"
```

Déconnectez-vous puis reconnectez-vous : l'interface d'administration est disponible sur [https://localhost/admin](https://localhost/admin).

## Documentation officielle de référence

- [Symfony](https://symfony.com/doc/current/index.html) — framework et commandes console
- [PHP](https://www.php.net/manual/fr/) — langage
- [Docker Compose](https://docs.docker.com/compose/) — lancement des services
- [FrankenPHP](https://frankenphp.dev/docs/) — serveur d'application PHP
- [Caddy](https://caddyserver.com/docs/) — serveur web et HTTPS
- [Doctrine ORM](https://www.doctrine-project.org/projects/orm.html) et [Doctrine Migrations](https://www.doctrine-project.org/projects/doctrine-migrations.html) — base de données et migrations
- [API Platform](https://api-platform.com/docs/) — API REST
- [EasyAdmin](https://symfony.com/bundles/EasyAdminBundle/current/index.html) — interface d'administration
- [AniList API](https://docs.anilist.co/) — API GraphQL utilisée pour l'import
