<div align="center">

# 🌳 Arbor

**Application web locale pour construire, modifier et organiser des arbres interactifs.**

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4)
![SQLite](https://img.shields.io/badge/stockage-SQLite-003B57)
![Interface](https://img.shields.io/badge/interface-responsive-278B73)
![Licence](https://img.shields.io/badge/licence-MIT-green)

![capture](public/image.png)

</div>

---

## Sommaire

- [Présentation](#présentation)
- [Fonctionnalités](#fonctionnalités)
- [Stack et architecture](#stack-et-architecture)
- [Démarrage rapide](#démarrage-rapide)
- [Utilisation](#utilisation)
- [Stockage des données](#stockage-des-données)
- [Structure du dépôt](#structure-du-dépôt)
- [Serveur Apache](#serveur-apache)
- [Licence](#licence)

## Présentation

Arbor représente les idées sous forme d’arbres. Un tableau contient une racine et des branches imbriquées à toute profondeur. Chaque branche peut avoir un nom et une durée estimée. Les tableaux et les préférences d’apparence sont sauvegardés dans une base SQLite locale.

## Fonctionnalités

- Créer plusieurs tableaux, leur donner un titre et passer de l’un à l’autre depuis la barre latérale.
- Renommer séparément le titre du tableau, sa racine et chaque branche.
- Ajouter une sous-branche à n’importe quel niveau ou supprimer une branche avec ses descendants.
- Adapter la largeur d’une branche à son texte jusqu’à la limite définie dans le code ; le texte long passe sur plusieurs lignes et la hauteur suit le contenu.
- Ajouter une durée à une branche, par exemple `5h30`.
- Choisir un thème clair, sombre, vintage ou personnalisé. Le thème personnalisé permet de choisir le fond et la couleur des bordures.
- Partager les mêmes préférences d’apparence entre tous les tableaux.
- Zoomer et dézoomer avec les boutons ou les raccourcis clavier.
- Faire défiler le tableau quand il dépasse la zone visible.
- Enregistrer automatiquement les changements dans SQLite.
- Adapter la mise en page aux écrans d’ordinateur, de tablette et de téléphone.

## Stack et architecture

| Partie | Technologies utilisées |
| --- | --- |
| Serveur et routage | PHP 8.1 ou plus récent, sans framework |
| Accès à la base | PDO et extension PDO SQLite |
| Stockage | SQLite |
| Interface | HTML, CSS et JavaScript natifs, sans framework JavaScript |
| Polices | Google Fonts, chargées depuis le navigateur |
| Serveur de développement | Serveur web intégré de PHP |
| Serveur de production possible | Apache avec `mod_rewrite` et `mod_ssl` si HTTPS est utilisé |

Le projet suit une organisation MVC légère : le contrôleur de page prépare la vue, le contrôleur d’arbres expose les actions JSON, et le modèle gère les tableaux et les requêtes PDO. Le routage est assuré par `index.php` à partir du paramètre `route`.

Les requêtes SQL utilisant des valeurs variables sont préparées avec `PDO::prepare()` et exécutées avec `PDOStatement::execute()`. Les scripts CSS et JavaScript ne nécessitent aucune installation de paquets.

### Routes JSON

| Méthode | URL | Action |
| --- | --- | --- |
| `GET` | `?route=api/tree` | Lire le tableau actuellement sélectionné |
| `PUT` | `?route=api/tree` | Enregistrer le titre et le contenu du tableau |
| `POST` | `?route=api/trees` | Créer et sélectionner un tableau |
| `POST` | `?route=api/tree/select` | Sélectionner un tableau à partir de son identifiant |
| `PUT` | `?route=api/appearance` | Enregistrer le thème et les couleurs globales |

## Démarrage rapide

### Prérequis

- PHP 8.1 ou plus récent.
- Les extensions `PDO` et `pdo_sqlite` activées.
- Un navigateur récent.
- Un accès Internet pour charger les polices Google Fonts ; l’application reste utilisable sans ces polices.

### Lancer en local

Depuis la racine du dépôt, lancez le serveur PHP intégré :

```sh
php -S 127.0.0.1:8000
```

Ouvrez <http://127.0.0.1:8000>. PHP doit pouvoir écrire dans `storage/`. La base et ses tables sont préparées au premier accès ; si aucun tableau n’existe, Arbor crée un tableau d’exemple.

## Utilisation

Cliquez sur **Nouveau tableau** pour créer un tableau vide. Le champ en haut de page modifie son titre. Ce titre est distinct du nom affiché dans la racine de l’arbre.

Cliquez sur **Ajouter une branche** pour ajouter une branche sous la racine. Le bouton `＋` d’une branche ajoute une sous-branche. Pour modifier un nom, utilisez le bouton crayon ou double-cliquez sur le texte. La touche `Entrée` ajoute une nouvelle ligne ; `Ctrl`+`Entrée` ou `⌘`+`Entrée` termine la modification. Les branches s’agrandissent avec leur contenu et rétrécissent lorsque le texte diminue. Le bouton `×` supprime une branche et tous ses descendants.

Le bouton `◷` ouvre le champ de durée estimée. Saisissez une valeur comme `5h30`, puis validez.

Le panneau **Paramètres** permet de choisir un thème pour toute l’application. Les couleurs personnalisées sont également partagées entre les tableaux. Les boutons `−` et `＋` changent le zoom ; le bouton **Ajuster** remet l’échelle à 100 %. Les barres de défilement apparaissent lorsque le contenu de l’arbre dépasse la zone disponible.

Les modifications sont enregistrées automatiquement. La barre latérale permet de sélectionner un tableau existant.

## Stockage des données

Les données sont conservées dans `storage/trees.sqlite` :

- `trees` contient les titres, le contenu JSON des arbres, les dates de modification et un champ `settings_json` conservé pour compatibilité avec l’ancien stockage par tableau.
- `app_settings` contient l’identifiant du tableau actuellement sélectionné (`current_tree_id`) et les préférences visuelles communes (`global_appearance`).
- À la première initialisation des préférences globales, le thème du tableau actuellement sélectionné est repris s’il existe. La migration de l’ancien format de tableau unique conserve son arbre.

La base est locale à la machine qui exécute PHP. Elle n’est pas synchronisée avec d’autres appareils.

## Structure du dépôt

```text
.
├── app/
│   ├── Controllers/
│   │   ├── PageController.php       # Prépare les données et charge la vue
│   │   └── TreeController.php       # Réponses JSON pour les tableaux et l’apparence
│   ├── Core/
│   │   └── Database.php             # Connexion PDO, schéma et migrations SQLite
│   ├── Models/
│   │   └── TreeModel.php            # Lecture et écriture des tableaux et réglages
│   └── Views/
│       └── tree.php                 # Document HTML et structure de l’interface
├── assets/
│   ├── css/
│   │   └── app.css                  # Thèmes, composants et règles responsive
│   └── js/
│       └── app.js                   # Arbre interactif, zoom et appels JSON
├── storage/
│   └── trees.sqlite                 # Base de données créée ou initialisée au lancement
├── .htaccess                       # Règles destinées à Apache
├── index.php                       # Point d’entrée et routage
├── LICENSE                         # Licence MIT
└── README.md
```

## Serveur Apache

Le fichier `.htaccess` contient des règles de réécriture, un filtre de certaines chaînes dans la query string et une redirection vers HTTPS. Il est destiné à Apache ; le serveur PHP intégré ignore ce fichier. Vérifiez et adaptez ces règles à l’hébergement choisi.

Avant toute publication, configurez le serveur pour que `storage/trees.sqlite` ne soit pas accessible en téléchargement HTTP. Cette protection doit être vérifiée dans la configuration réelle de l’hébergement.

## Licence

Arbor est distribué sous licence MIT. Consultez le fichier [LICENSE](LICENSE) pour le texte complet et l’attribution.
