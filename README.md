<h1 align="center">The Music Memory</h1>

<p align="center">
  <em>Cataloguer et partager sa collection musicale : albums, musiques et wishlist</em>
</p>
<p align="center">
  <img src="docs/cat.gif" alt="Sillon" width="50%">
</p>
<p align="center">
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-FF2D20?style=flat-square&logo=laravel&logoColor=white">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-777BB4?style=flat-square&logo=php&logoColor=white">
  <img alt="Bootstrap 5.3.8" src="https://img.shields.io/badge/Bootstrap-5.3.8-7952B3?style=flat-square&logo=bootstrap&logoColor=white">
  <img alt="Statut" src="https://img.shields.io/badge/statut-en%20d%C3%A9veloppement-f96a2e?style=flat-square">
</p>

<p align="center">
  <a href="#fonctionnalités">Fonctionnalités</a> ·
  <a href="#architecture">Architecture</a> ·
  <a href="#direction-artistique">Direction artistique</a> ·
  <a href="#feuille-de-route">Feuille de route</a>
</p>

---

## À propos

**The Music Memory** est une application web Laravel qui permet à chaque utilisateur de constituer sa collection d'albums qu'il possède et de suivre sa wishlist. L'interface s'appuie sur une identité visuelle inspirée des années 70 : bandes colorées, ombres dures et typographie à empattements arrondis.

Lien de notre API reliée à ce projet https://github.com/toki-tofu/TheMusicMemoryAPI

## Fonctionnalités

| État | Fonctionnalité |
|:---:|---|
| Disponible | Inscription et connexion |
| Disponible | Espace compte : changement de mot de passe, déconnexion, suppression du compte |
| Disponible | Barre de recherche d'albums et d'artistes|
| Disponible | Onglets Albums, Musiques, Wishlist et Amis |
| Disponible | Carrousel 3D des albums |

## Stack technique

| Couche | Technologie |
|---|---|
| Serveur | Laravel (PHP) |
| Vues | Blade |
| Interface | Bootstrap 5.3.8 (CDN jsDelivr) |
| Styles | CSS personnalisé basé sur des variables (`public/css/style.css`) |
| Scripts | JavaScript natif|
| Polices | Caprasimo (titres) et Instrument Sans (texte), via Google Fonts |
| Base de données | [Spotify](https://developer.spotify.com/personal/documentation/web-api) <br> Notre [API](https://github.com/toki-tofu/TheMusicMemoryAPI) personelle |

## Architecture

```mermaid
flowchart LR
    B[Navigateur] -->|requête HTTP| R[routes/web.php]
    R --> C[UserController]
    C --> V[Vue Blade]
    V --> L[layouts.mainLayout]
    L --> N[shared.navbar]
    L --> P["public/ : css, js, images"]
```

```text
.
├── app/Http/Controllers/
│   └── UserController.php          Inscription, connexion, compte
├── resources/views/
│   ├── layouts/
│   │   └── mainLayout.blade.php    Gabarit commun, seul @yield('content') change
│   ├── shared/
│   │   ├── navbar.blade.php        Barre du haut, fixe sur toutes les pages
│   │   └── message.blade.php       Messages de retour
│   └── account.blade.php           Page « Ma collection »
├── public/
│   ├── css/                        style.css, carrousel.css, background.jpg
│   ├── js/                         app.js, caroussel.js
│   └── img/albums/                 Pochettes du carrousel
├── docs/                           Visuels du README
└── routes/web.php
```

Le layout expose deux emplacements pour les assets propres à une page : `@stack('head')` pour le CSS et `@stack('scripts')` pour le JavaScript.

## Direction artistique

<p align="center">
  <img src="docs/palette.svg" alt="Palette Sillon" width="100%">
</p>

La palette est mesurée sur l'image de fond du projet : un charbon et sept bandes de couleur, reprises en haut de chaque page.

**Principes**

- Angles droits partout.
- Bordures de 2 px et ombres dures, sans flou.
- Sept bandes colorées sous la barre de navigation.
- Titres en Caprasimo, texte courant en Instrument Sans.


## Conventions

- Toute classe CSS personnalisée est préfixée `tmm-` pour éviter les collisions avec Bootstrap. (tmm pour The Music Memory)
- Les couleurs et les formes passent par les variables de `style.css`, jamais en dur.
- Un composant avec ses propres assets les déclare avec `@push('head')` et `@push('scripts')`.
- Aucun code Blade dans les fichiers de `public/`.

## Feuille de route

- [ ] Vérifier que le groupe `admin/*` est protégé par le middleware `auth`
- [ ] Limiter les tentatives sur `authenticate` et `adduser` (`throttle`)
- [ ] Demander le mot de passe avant la suppression d'un compte
- [ ] Héberger et compresser les images (`background.jpg`, pochettes)
- [ ] Terms of service
- [ ] Wishlist
- [ ] Noter les albums
- [ ] Vitrine de compte

## Licence et auteur

###  License

This project is licensed under the GNU GENERAL PUBLIC LICENSE - see [LICENSE](LICENSE) for details.

Auteurs : @Lejo54 @toki-tofu @KitsuneNoMegami @Arthur
