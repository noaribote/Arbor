<div align="center">

# 🌳 Arbor

**Application web pour organiser des idées en arbres interactifs (Optimisé pour PBS & WBS).**

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4)
![SQLite](https://img.shields.io/badge/stockage-SQLite-003B57)
![PostgreSQL](https://img.shields.io/badge/stockage-PostgreSQL-4169E1)
![Interface](https://img.shields.io/badge/interface-responsive-278B73)
![Licence](https://img.shields.io/badge/licence-MIT-green)

![Capture d’écran d’Arbor](image.png)

</div>

---

## Sommaire

- [Présentation](#présentation)
- [Fonctionnalités](#fonctionnalités)
- [Technologies et architecture](#technologies-et-architecture)
- [Démarrage rapide](#démarrage-rapide)
- [Utilisation](#utilisation)
- [Stockage des données](#stockage-des-données)
- [Structure du dépôt](#structure-du-dépôt)
- [Apache](#apache)
- [Auteur et licence](#auteur-et-licence)
- [Mention](#avertissement-relatif-a-lusage-de-lia)

## Présentation

Arbor est une application PHP qui permet de structurer des idées sous forme de branches imbriquées. Choisissez **SQLite** pour enregistrer vos tableaux dans un fichier local ou **PostgreSQL** pour utiliser un serveur de base de données local ou distant.

## Fonctionnalités

- Créer des tableaux, les renommer et passer de l’un à l’autre.
- Ajouter des branches et des sous-branches, modifier leur texte et supprimer une branche avec ses descendants.
- Déplacer une branche sous une autre branche par Drag & Drop avec une souris.
- Associer une durée indicative à une branche.
- Choisir un thème clair, sombre, vintage ou personnalisé : les préférences d’apparence sont communes aux tableaux.
- Personnaliser le fond et les bordures dans le thème personnalisé.
- Zoomer avec les boutons ou les raccourcis `Ctrl`/`Cmd` + `+` et `Ctrl`/`Cmd` + `-`, puis revenir à 100 % avec **Ajuster**.
- Enregistrer automatiquement les changements dans la base choisie.
- Utiliser une interface responsive sur ordinateur, tablette et téléphone.

## Technologies et architecture

| Partie | Technologies |
| --- | --- |
| Serveur et routage | PHP 8.1 ou plus récent, sans framework |
| Base de données | PDO avec `pdo_sqlite` ou `pdo_pgsql` |
| Interface | HTML, CSS et JavaScript natifs |
| Polices | Google Fonts (DM Sans et Manrope), avec polices de repli si elles ne sont pas accessibles |
| Serveur local | Serveur web intégré de PHP |
| Serveur Apache | `.htaccess` fourni, à vérifier et adapter à l’hébergement |

Le point d’entrée `index.php` route les requêtes vers les contrôleurs. `PageController` prépare les données initiales de la vue. `TreeController` traite les opérations JSON. `TreeModel` gère les tableaux et les réglages avec des requêtes PDO préparées. `Database` initialise le schéma de la version choisie et applique les migrations présentes dans le code.

Les scripts front-end ne nécessitent ni gestionnaire de paquets ni étape de compilation.

### Routes JSON

Les routes sont servies par `index.php` avec le paramètre `route` :

| Méthode | URL | Action |
| --- | --- | --- |
| `GET` | `?route=api/tree` | Lire le tableau actuellement sélectionné |
| `PUT` | `?route=api/tree` | Enregistrer le titre et le contenu du tableau |
| `POST` | `?route=api/trees` | Créer et sélectionner un tableau |
| `POST` | `?route=api/tree/select` | Sélectionner un tableau à partir de son identifiant |
| `PUT` | `?route=api/appearance` | Enregistrer le thème et les couleurs globales |

## Démarrage rapide

### Prérequis

- PHP 8.1 ou plus récent, avec `PDO` et le pilote de la version choisie (`pdo_sqlite` ou `pdo_pgsql`).
- Un navigateur récent.
- Un accès Internet pour charger les polices Google Fonts ; l’application reste utilisable sans elles.

### Option 1 — SQLite

Le point d’entrée de l’application se trouve dans le sous-dossier `Arbor SQLite`. Depuis la racine du dépôt, lancez le serveur PHP en précisant ce dossier comme racine web :

```sh
php -S 127.0.0.1:8000 -t "Arbor SQLite"
```

Ouvrez <http://127.0.0.1:8000>. PHP doit pouvoir écrire dans `Arbor SQLite/storage/`. La base et les tables sont initialisées lors du premier accès ; si la base ne contient aucun tableau, un tableau d’exemple est créé.

### Option 2 — PostgreSQL

1. Démarrez PostgreSQL et créez une base vide dédiée à Arbor. Le compte utilisé doit pouvoir se connecter, utiliser le schéma cible, y créer des tables et lire et modifier les données.
2. Activez `pdo_pgsql` dans le PHP qui sert Arbor. Sous XAMPP, décommentez `extension=pdo_pgsql` dans `php.ini`, puis redémarrez Apache.
3. Dans `Arbor PostgreSQL/app/Core/`, copiez [database.example.php](Arbor%20PostgreSQL/app/Core/database.example.php) vers `database.local.php` si ce dernier est absent. Adaptez les valeurs à votre serveur.

```php
<?php
return [
    'DB_CONNECTION' => 'pgsql',
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '5432',
    'DB_DATABASE' => 'arbor',
    'DB_USERNAME' => 'arbor',
    'DB_PASSWORD' => 'à_remplacer',
];
```

Vous pouvez aussi définir ces six variables dans l’environnement de PHP. Elles ont priorité sur le fichier local, même si leur valeur est vide. Gardez `database.local.php` hors du dépôt.

Depuis la racine du dépôt, lancez le serveur de développement PHP avec la commande suivante.

```sh
php -S 127.0.0.1:8000 -t "Arbor PostgreSQL"
```

Ouvrez <http://127.0.0.1:8000>. À la première connexion à une base vide, Arbor crée les tables `trees` et `app_settings`, un tableau d’exemple et les réglages globaux. Aucun import SQL n’est nécessaire. Chaque nouveau tableau correspond à une ligne dans `trees`.

Pour vérifier l’enregistrement, créez un tableau, ajoutez une branche et rechargez la page après la sauvegarde. En cas de **connexion refusée**, vérifiez que PostgreSQL écoute sur l’hôte et le port configurés. Remplacez `5432` par le port réel de votre serveur si nécessaire.

## Utilisation

**Nouveau tableau** crée un tableau vide. Le champ de titre en haut de page modifie son nom. La racine de l’arbre sert de parent aux branches et n’est pas affichée comme une carte dans l’interface.

**Ajouter une branche** ajoute une branche sous la racine. Le bouton `＋` d’une branche ajoute une sous-branche. Modifiez le texte avec le bouton crayon ou en double-cliquant sur la branche. Dans l’éditeur, `Entrée` ajoute une nouvelle ligne et `Ctrl`+`Entrée` ou `Cmd`+`Entrée` termine la modification. Faites glisser le numéro d’une branche vers une zone de dépôt pour la déplacer sous une autre branche. Le bouton `×` supprime la branche et tous ses descendants.

Le bouton `◷` ouvre le champ de durée indicative. Saisissez une valeur telle que `5h30`, puis validez.

Le panneau **Paramètres** permet de choisir l’apparence commune à tous les tableaux. Les couleurs personnalisées s’appliquent au thème personnalisé. Le zoom est réglable entre 50 % et 170 % ; **Ajuster** remet l’échelle à 100 % et la zone de défilement au début.

Les modifications du contenu et de l’apparence sont enregistrées automatiquement. La barre latérale permet d’ouvrir un tableau existant.

## Stockage des données

La base SQLite se trouve dans `Arbor SQLite/storage/trees.sqlite`.

- `trees` stocke les titres, le contenu JSON des arbres, les dates de modification et `settings_json`, champ conservé pour compatibilité avec l’ancien stockage par tableau.
- `app_settings` stocke l’identifiant du tableau sélectionné (`current_tree_id`) et les préférences d’apparence communes (`global_appearance`).
- Lors de la première initialisation des préférences globales, le code reprend les réglages visuels du tableau sélectionné s’ils sont disponibles. La version SQLite inclut aussi une migration de l’ancien schéma à tableau unique.

Avec PostgreSQL, les données résident dans la base indiquée par `DB_DATABASE`. Le passage de SQLite à PostgreSQL ne transfère pas automatiquement les tableaux existants.

## Structure du dépôt

```text
.
├── Arbor PostgreSQL/                  # Même organisation que Arbor SQLite/, sans storage/
│   ├── app/Core/Database.php          # Connexion et initialisation PostgreSQL
│   └── app/Core/database.example.php  # Modèle de configuration
├── Arbor SQLite/
│   ├── app/
│   │   ├── Controllers/
│   │   │   ├── PageController.php     # Prépare les données de la page
│   │   │   └── TreeController.php     # Routes JSON
│   │   ├── Core/
│   │   │   └── Database.php           # Connexion, schéma et migrations SQLite
│   │   ├── Models/
│   │   │   └── TreeModel.php          # Lecture et écriture des tableaux et réglages
│   │   └── Views/
│   │       └── tree.php               # Document HTML de l’interface
│   ├── assets/
│   │   ├── css/app.css                # Styles, thèmes et règles responsive
│   │   └── js/app.js                  # Interactions, rendu, zoom et appels JSON
│   ├── public/                        # Icônes de l’application
│   ├── storage/trees.sqlite           # Base SQLite
│   ├── .htaccess                      # Règles destinées à Apache
│   └── index.php                      # Point d’entrée et routage
├── image.png                          # Capture d’écran du README
├── LICENSE                            # Licence MIT
└── README.md
```

## Apache

Le fichier `.htaccess` de chaque version contient une redirection HTTP vers HTTPS, des règles de réécriture et des conditions portant sur certaines chaînes de la query string. Il s’applique uniquement si Apache et `mod_rewrite` sont configurés pour lire les fichiers `.htaccess`. Vérifiez ces règles dans le contexte réel de l’hébergement.

La base SQLite se trouve sous le répertoire de l’application. En cas de déploiement, configurez le serveur pour empêcher son téléchargement HTTP et vérifiez que le processus PHP peut écrire dans `storage/`.

## Auteur et licence

**RIBOTE--MORAL Noa** : [Portfolio](https://noaribote.fr) · [LinkedIn](https://www.linkedin.com/in/ribote-noa)

Arbor est distribué sous licence MIT. Consultez le fichier [LICENSE](LICENSE) pour le texte complet et l’attribution.

## Avertissement relatif à l'usage de l'IA

L’auteur a utilisé des outils d’intelligence artificielle générative comme aide au développement, notamment pour certaines tâches complexes ou répétitives. Il a examiné et vérifié les contenus générés avant leur intégration au projet et demeure responsable du code et des choix de conception.
