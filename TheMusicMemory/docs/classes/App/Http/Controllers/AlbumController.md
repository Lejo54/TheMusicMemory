
Pages et endpoints liés au catalogue : recherche, fiche album, fiche artiste.

Les méthodes qui renvoient une vue (searchGlobal, searchOneAlbum,
searchArtistAlbums) passent par 

- **See:** \App\Http\Controllers\self::respond() pour intercepter
les erreurs Spotify. Les autres renvoient directement du JSON.

***

* Full name: `\App\Http\Controllers\AlbumController`
* Parent class: [`\App\Http\Controllers\Controller`](./Controller)

## Properties

### spotify

```php
private \App\Services\CatalogClient $spotify
```

***

## Methods

### __construct

```php
public __construct(\App\Services\CatalogClient $spotify): mixed
```

**Parameters:**

| Parameter  | Type                            | Description                                           |
|------------|---------------------------------|-------------------------------------------------------|
| `$spotify` | **\App\Services\CatalogClient** | Client du catalogue, injecté par le conteneur Laravel |

***

### searchGlobal

Recherche globale (artistes + albums) et affichage de la page de résultats.

```php
public searchGlobal(\Illuminate\Http\Request $request): \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
```

Si l'utilisateur est connecté, récupère aussi sa collection pour
afficher « ✓ / − » sur les albums déjà possédés.

**Parameters:**

| Parameter  | Type                         | Description                                          |
|------------|------------------------------|------------------------------------------------------|
| `$request` | **\Illuminate\Http\Request** | Champs : q (2..100 car.), offset (0..990, optionnel) |

**Return Value:**


Vue « research », ou retour arrière avec l'erreur Spotify

***

### searchArtists

Endpoint JSON : recherche d'artistes par nom.

```php
public searchArtists(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
```

**Parameters:**

| Parameter  | Type                         | Description                |
|------------|------------------------------|----------------------------|
| `$request` | **\Illuminate\Http\Request** | Champ : name (2..100 car.) |

**Return Value:**

{"data": [...]} ou {"error": "..."} avec le code 502

***

### searchAlbums

Endpoint JSON : recherche d'albums par titre, avec artiste optionnel.

```php
public searchAlbums(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
```

**Parameters:**

| Parameter  | Type                         | Description                                                                      |
|------------|------------------------------|----------------------------------------------------------------------------------|
| `$request` | **\Illuminate\Http\Request** | Champs : title (2..100), artist (max 100, optionnel), offset (0..990, optionnel) |

**Return Value:**

{"data": [...]} ou {"error": "..."} avec le code 502

***

### searchOneAlbum

Affiche la fiche d'un album avec ses pistes.

```php
public searchOneAlbum(string $albumId): \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
```

**Parameters:**

| Parameter  | Type       | Description           |
|------------|------------|-----------------------|
| `$albumId` | **string** | ID Spotify de l'album |

***

### searchArtistAlbums

Affiche la fiche d'un artiste et une page de sa discographie.

```php
public searchArtistAlbums(\Illuminate\Http\Request $request, string $artistId): \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
```

**Parameters:**

| Parameter   | Type                         | Description                        |
|-------------|------------------------------|------------------------------------|
| `$request`  | **\Illuminate\Http\Request** | Champ : offset (0..990, optionnel) |
| `$artistId` | **string**                   | ID Spotify de l'artiste            |

***

### respond

Centralise la gestion des erreurs du catalogue.

```php
private respond(\Closure $callback): \Illuminate\Http\JsonResponse
```

**Parameters:**

| Parameter   | Type         | Description                   |
|-------------|--------------|-------------------------------|
| `$callback` | **\Closure** | Appel au catalogue à exécuter |

**Return Value:**

{"data": ...} en cas de succès,
{"error": "..."} avec le code 502 sinon

***
