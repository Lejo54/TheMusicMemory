
Gestion des comptes et de la collection d'albums.

L'authentification n'utilise PAS le guard Laravel : la session contient
« user_token » (JWT de l'API) et « user » (id + login).

Les retours utilisateur passent par un message flash : ->with('message', ...)
affiché par le partial shared/message.blade.php.

***

* Full name: `\App\Http\Controllers\UserController`
* Parent class: [`\App\Http\Controllers\Controller`](./Controller)

## Methods

### connect

Connecte un utilisateur avec son login et son mot de passe.

```php
public connect(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
```

**Parameters:**

| Parameter  | Type                         | Description                                    |
|------------|------------------------------|------------------------------------------------|
| `$request` | **\Illuminate\Http\Request** | Champs : login, password (max 100 car. chacun) |

**Return Value:**

Vers « view_account » en cas de succès,
sinon vers « view_signin » avec un message

***

### create

Crée un nouveau compte.

```php
public create(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
```

**Parameters:**

| Parameter  | Type                         | Description                       |
|------------|------------------------------|-----------------------------------|
| `$request` | **\Illuminate\Http\Request** | Champs : login, password, confirm |

**Return Value:**

Vers « view_signin » en cas de succès,
sinon vers « view_signup » avec un message

***

### updatePassword

Met à jour le mot de passe de l'utilisateur connecté.

```php
public updatePassword(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
```

**Parameters:**

| Parameter  | Type                         | Description                           |
|------------|------------------------------|---------------------------------------|
| `$request` | **\Illuminate\Http\Request** | Champs : newpassword, confirmpassword |

***

### addAlbum

Ajoute un album à la collection de l'utilisateur connecté.

```php
public addAlbum(\Illuminate\Http\Request $request, string $albumId): \Illuminate\Http\RedirectResponse
```

**Parameters:**

| Parameter  | Type                         | Description           |
|------------|------------------------------|-----------------------|
| `$request` | **\Illuminate\Http\Request** |                       |
| `$albumId` | **string**                   | ID Spotify de l'album |

***

### deleteAlbum

Retire un album de la collection de l'utilisateur connecté.

```php
public deleteAlbum(\Illuminate\Http\Request $request, string $albumId): \Illuminate\Http\RedirectResponse
```

**Parameters:**

| Parameter  | Type                         | Description           |
|------------|------------------------------|-----------------------|
| `$request` | **\Illuminate\Http\Request** |                       |
| `$albumId` | **string**                   | ID Spotify de l'album |

***

### getUserCollection

Retourne en JSON la collection de l'utilisateur, enrichie avec le catalogue.

```php
public getUserCollection(\Illuminate\Http\Request $request): \Illuminate\Http\JsonResponse
```

Consommé par public/js/carrousel.js.

**Parameters:**

| Parameter  | Type                         | Description |
|------------|------------------------------|-------------|
| `$request` | **\Illuminate\Http\Request** |             |

**Return Value:**

Liste d'albums
[{id, title, image, artist, year, tracks, url}] ou {"error": "..."} avec le code 500

***

### delete

Supprime le compte de l'utilisateur connecté.

```php
public delete(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
```

**Parameters:**

| Parameter  | Type                         | Description |
|------------|------------------------------|-------------|
| `$request` | **\Illuminate\Http\Request** |             |

***

### disconnect

Déconnecte l'utilisateur.

```php
public disconnect(\Illuminate\Http\Request $request): \Illuminate\Http\RedirectResponse
```

**Parameters:**

| Parameter  | Type                         | Description |
|------------|------------------------------|-------------|
| `$request` | **\Illuminate\Http\Request** |             |

**Return Value:**

Vers « view_signin »

***
