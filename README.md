# BiblioGest

BiblioGest est une application Symfony de gestion de bibliothèque. Elle propose un catalogue public des ouvrages disponibles et une interface d’administration sécurisée pour gérer les livres, les adhérents, les emprunts et les retours.

## Fonctionnalités publiques

- consultation des livres actuellement disponibles ;
- recherche par titre ou auteur ;
- filtre par catégorie ;
- consultation de la fiche détaillée d’un livre ;
- accès à la connexion administrateur.

## Fonctionnalités administratives

- authentification sécurisée avec protection CSRF et contrôle du rôle `ROLE_ADMIN` ;
- tableau de bord avec statistiques sur les livres, adhérents et emprunts ;
- création, consultation, modification et suppression contrôlée des livres ;
- création, consultation, modification et suppression contrôlée des adhérents ;
- consultation de l’historique des emprunts d’un adhérent ;
- création d’un emprunt à partir des seuls livres disponibles ;
- enregistrement du retour d’un livre ;
- affichage des emprunts en cours, retournés ou en retard.

Un livre ou un adhérent possédant un historique d’emprunt ne peut pas être supprimé. Les emprunts ne peuvent être ni modifiés manuellement ni supprimés.

## Prérequis

- PHP 8.2 ou une version compatible ;
- Composer ;
- MariaDB ou MySQL avec l’extension PHP PDO correspondante ;
- Symfony CLI, facultatif mais recommandé pour le serveur de développement.

## Installation

Installer les dépendances :

```bash
composer install
```

Créer un fichier `.env.local` et y configurer la connexion à la base de développement. Ce fichier est ignoré par Git :

```dotenv
DATABASE_URL="mysql://utilisateur:mot_de_passe@127.0.0.1:3306/bibliogest?serverVersion=10.4.32-MariaDB&charset=utf8mb4"
```

Adapter `serverVersion` à la version réellement installée, puis créer la base et appliquer les migrations :

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate --no-interaction
```

Charger les données de démonstration :

```bash
php bin/console doctrine:fixtures:load
```

Cette dernière commande remplace le contenu existant de la base ciblée. Elle ne doit être utilisée que sur une base de développement appropriée.

## Lancement de l’application

Avec Symfony CLI :

```bash
symfony server:start
```

L’application est alors accessible à l’adresse indiquée par Symfony CLI, généralement `https://127.0.0.1:8000`.

Sans Symfony CLI, le serveur PHP intégré peut être utilisé depuis la racine du projet :

```bash
php -S 127.0.0.1:8000 -t public
```

L’application est alors disponible sur `http://127.0.0.1:8000`.

## Compte administrateur de démonstration

- Email : `admin@bibliogest.fr`
- Mot de passe : `Admin123!`

> Ces identifiants sont exclusivement réservés à la démonstration. Ils doivent être remplacés ou supprimés avant toute utilisation dans un environnement exposé ou de production.

## Base de test

Les tests utilisent explicitement la base séparée `bibliogest_test`, configurée dans `.env.test`. Ils ne chargent pas les fixtures de développement. Les données créées par les tests fonctionnels sont isolées dans des transactions puis annulées après chaque test.

Créer la base de test si nécessaire :

```bash
php bin/console doctrine:database:create --env=test --if-not-exists
```

Lancer la suite de tests :

```bash
php bin/phpunit --testdox
```

## Commandes de validation

```bash
php bin/console lint:yaml config
php bin/console lint:twig templates
php bin/console lint:container
php bin/console doctrine:mapping:info
php bin/console doctrine:schema:validate
php bin/console doctrine:schema:validate --env=test
php bin/console doctrine:migrations:status
composer validate --no-check-publish
php bin/phpunit --testdox
```

## Règles métier principales

- un emprunt dure 14 jours à compter de sa date d’enregistrement ;
- `EmpruntManager` définit les dates et gère automatiquement la disponibilité des livres ;
- seuls les livres disponibles peuvent être empruntés ;
- le retour d’un livre est effectué uniquement en POST avec un jeton CSRF propre à l’emprunt ;
- un emprunt déjà retourné ne peut pas être retourné une seconde fois ;
- l’historique des emprunts est conservé : les emprunts ne sont pas supprimables ;
- un livre ou un adhérent ayant un historique d’emprunt ne peut pas être supprimé.

## Principales routes

| Fonction | Méthode | Route |
|---|---|---|
| Catalogue public | GET | `/` |
| Détail public d’un livre | GET | `/livres/{id}` |
| Connexion administrateur | ANY | `/login` |
| Déconnexion | ANY | `/logout` |
| Tableau de bord | GET | `/admin` |
| Gestion des livres | GET | `/admin/livres` |
| Nouveau livre | GET, POST | `/admin/livres/nouveau` |
| Gestion des adhérents | GET | `/admin/adherents` |
| Nouvel adhérent | GET, POST | `/admin/adherents/nouveau` |
| Gestion des emprunts | GET | `/admin/emprunts` |
| Nouvel emprunt | GET, POST | `/admin/emprunts/nouveau` |
| Enregistrer un retour | POST | `/admin/emprunts/{id}/retour` |

Toutes les routes sous `/admin` nécessitent le rôle `ROLE_ADMIN`.

## Structure simplifiée

```text
assets/                 Ressources front-end
config/                 Configuration Symfony, Doctrine et sécurité
migrations/             Migrations Doctrine
public/                 Point d’entrée HTTP
src/
├── Controller/         Contrôleurs publics et administratifs
├── DataFixtures/       Données de démonstration
├── Entity/             Entités Doctrine
├── Form/               Formulaires Symfony
├── Repository/         Requêtes Doctrine
└── Service/            Logique métier, dont EmpruntManager
templates/              Templates Twig publics et administratifs
tests/
├── Functional/         Tests HTTP et de sécurité
└── Unit/               Tests unitaires de la logique métier
```

## Technologies utilisées

- PHP 8.2+ ;
- Symfony 7.4 ;
- Doctrine ORM et Doctrine Migrations ;
- MariaDB/MySQL ;
- Twig ;
- Symfony Security ;
- Symfony Forms et Validator ;
- PHPUnit 11.
