
Client de l'API TheMusicMemory (comptes utilisateurs et collections).

Deux niveaux d'authentification :
 - une clé d'API applicative (en-tête X-API-Key), toujours envoyée ;
 - le JWT de l'utilisateur (Bearer), envoyé pour les routes /me.

Convention : quand l'API répond 401, la plupart des méthodes retournent
null au lieu de lever l'exception. L'appelant DOIT tester ce null.

***

* Full name: `\App\Services\UserDatabase`

## Constants

| Constant  | Visibility | Type | Value                                              |
|-----------|------------|------|----------------------------------------------------|
| `API_URL` | private    |      | 'https://themusicmemory-api.toki2tofu.workers.dev' |

## Properties

### APItoken

Clé d'API applicative (config services.themusicmemory.token).

```php
private string $APItoken
```

***

### cacheTtl

Durée de vie du cache de collection, en secondes.

```php
private int $cacheTtl
```

***

## Methods

### __construct

Charge la clé d'API depuis la configuration.

```php
public __construct(): mixed
```

***

### checkLogin

Vérifie la longueur du login.

```php
private checkLogin(string $l): bool
```

**Parameters:**

| Parameter | Type       | Description |
|-----------|------------|-------------|
| `$l`      | **string** | Login saisi |

**Return Value:**

Vrai si le login a au moins 5 caractères

***

### specialChars

Indique si la chaîne contient au moins un caractère non alphanumérique.

```php
private specialChars(string $str): bool
```

**Parameters:**

| Parameter | Type       | Description     |
|-----------|------------|-----------------|
| `$str`    | **string** | Chaîne à tester |

***

### checkPassword

Vérifie la politique de mot de passe.

```php
private checkPassword(string $p): bool
```

**Parameters:**

| Parameter | Type       | Description        |
|-----------|------------|--------------------|
| `$p`      | **string** | Mot de passe saisi |

**Return Value:**

Vrai si >= 12 caractères avec un caractère spécial

***

### createUser

Crée un compte utilisateur.

```php
public createUser(string $login, string $pwd): null|void
```

**Parameters:**

| Parameter | Type       | Description                                                    |
|-----------|------------|----------------------------------------------------------------|
| `$login`  | **string** | Login (>= 5 caractères)                                        |
| `$pwd`    | **string** | Mot de passe (voir {@see \App\Services\self::checkPassword()}) |

**Return Value:**

null si l'API répond 401, rien sinon

**Throws:**

Si le login ou le mot de passe est invalide
- [`Exception`](../../Exception)
Si l'API répond une autre erreur 4xx/5xx
- [`RequestException`](../../Illuminate/Http/Client/RequestException)

***

### connectUser

Authentifie un utilisateur.

```php
public connectUser(string $login, string $pwd): array{token: string, user: array{id: mixed, login: string}}|null
```

**Parameters:**

| Parameter | Type       | Description  |
|-----------|------------|--------------|
| `$login`  | **string** | Login        |
| `$pwd`    | **string** | Mot de passe |

**Return Value:**


Les données de session, ou null si identifiants incorrects (401)

**Throws:**

Si l'API répond une autre erreur 4xx/5xx
- [`RequestException`](../../Illuminate/Http/Client/RequestException)

***

### changePassword

Change le mot de passe de l'utilisateur connecté.

```php
public changePassword(string $jwt, string $newPwd): \Illuminate\Http\Client\Response|null
```

**Parameters:**

| Parameter | Type       | Description          |
|-----------|------------|----------------------|
| `$jwt`    | **string** | JWT de l'utilisateur |
| `$newPwd` | **string** | Nouveau mot de passe |

**Return Value:**

null si l'API répond 401

**Throws:**

Si le mot de passe est invalide
- [`Exception`](../../Exception)
Si l'API répond une autre erreur 4xx/5xx
- [`RequestException`](../../Illuminate/Http/Client/RequestException)

***

### addAlbumToCollection

Ajoute un album à la collection de l'utilisateur.

```php
public addAlbumToCollection(string $jwt, string $albumId): array|null
```

**Parameters:**

| Parameter  | Type       | Description           |
|------------|------------|-----------------------|
| `$jwt`     | **string** | JWT de l'utilisateur  |
| `$albumId` | **string** | ID Spotify de l'album |

**Return Value:**

Réponse de l'API, ou null si 401

**Throws:**

Si l'API répond une autre erreur 4xx/5xx
- [`RequestException`](../../Illuminate/Http/Client/RequestException)

***

### deleteAlbumFromCollection

Retire un album de la collection de l'utilisateur.

```php
public deleteAlbumFromCollection(string $jwt, string $albumId): array|null
```

**Parameters:**

| Parameter  | Type       | Description           |
|------------|------------|-----------------------|
| `$jwt`     | **string** | JWT de l'utilisateur  |
| `$albumId` | **string** | ID Spotify de l'album |

**Return Value:**

Réponse de l'API, ou null si 401

**Throws:**

Si l'API répond une autre erreur 4xx/5xx
- [`RequestException`](../../Illuminate/Http/Client/RequestException)

***

### getUserCollection

Récupère la collection de l'utilisateur.

```php
public getUserCollection(string $jwt, bool $toRefresh): array{albums?: list<array{albumId: string}>}|null
```

**Parameters:**

| Parameter    | Type       | Description                                                                                      |
|--------------|------------|--------------------------------------------------------------------------------------------------|
| `$jwt`       | **string** | JWT de l'utilisateur                                                                             |
| `$toRefresh` | **bool**   | ATTENTION : nom trompeur. true = passer par le cache (1 h),
false = appeler l'API à chaque fois. |

**Return Value:**

null si 401

**Throws:**

Si l'API répond une autre erreur 4xx/5xx
- [`RequestException`](../../Illuminate/Http/Client/RequestException)

***

### client

Construit une requête HTTP avec la clé d'API (et le JWT si fourni).

```php
private client(string|null $jwt = null): \Illuminate\Http\Client\PendingRequest
```

**Parameters:**

| Parameter | Type             | Description                      |
|-----------|------------------|----------------------------------|
| `$jwt`    | **string\|null** | JWT de l'utilisateur (optionnel) |

***

### post

POST vers l'API (lève une exception sur 4xx/5xx).

```php
private post(string $path, array|null $data = [], string|null $jwt = null): \Illuminate\Http\Client\Response
```

**Parameters:**

| Parameter | Type             | Description                      |
|-----------|------------------|----------------------------------|
| `$path`   | **string**       | Chemin relatif                   |
| `$data`   | **array\|null**  | Corps JSON                       |
| `$jwt`    | **string\|null** | JWT de l'utilisateur (optionnel) |

***

### get

GET vers l'API (lève une exception sur 4xx/5xx).

```php
private get(string $path, array $query = [], string|null $jwt = null): \Illuminate\Http\Client\Response
```

**Parameters:**

| Parameter | Type             | Description                      |
|-----------|------------------|----------------------------------|
| `$path`   | **string**       | Chemin relatif                   |
| `$query`  | **array**        | Paramètres de requête            |
| `$jwt`    | **string\|null** | JWT de l'utilisateur (optionnel) |

***

### delete

DELETE vers l'API (lève une exception sur 4xx/5xx).

```php
private delete(string $path, array|null $data = [], string|null $jwt = null): \Illuminate\Http\Client\Response
```

**Parameters:**

| Parameter | Type             | Description                      |
|-----------|------------------|----------------------------------|
| `$path`   | **string**       | Chemin relatif                   |
| `$data`   | **array\|null**  | Corps JSON                       |
| `$jwt`    | **string\|null** | JWT de l'utilisateur (optionnel) |

***

### patch

PATCH vers l'API (lève une exception sur 4xx/5xx).

```php
private patch(string $path, array|null $data = [], string $jwt): \Illuminate\Http\Client\Response
```

**Parameters:**

| Parameter | Type            | Description          |
|-----------|-----------------|----------------------|
| `$path`   | **string**      | Chemin relatif       |
| `$data`   | **array\|null** | Corps JSON           |
| `$jwt`    | **string**      | JWT de l'utilisateur |

***

### getToken

Retourne la clé d'API applicative.

```php
private getToken(): string
```

**Throws:**

Si la clé n'est pas configurée
- [`RuntimeException`](../../RuntimeException)

***
