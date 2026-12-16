
Summary of CatalogClient
All the route for the Catalogue API (here spotify)

***

* Full name: `\App\Services\CatalogClient`

## Constants

| Constant    | Visibility | Type | Value                                    |
|-------------|------------|------|------------------------------------------|
| `API_URL`   | private    |      | 'https://api.spotify.com/v1'             |
| `TOKEN_URL` | private    |      | 'https://accounts.spotify.com/api/token' |
| `TOKEN_KEY` | private    |      | 'spotify:access_token'                   |

## Properties

### clientId

```php
private string $clientId
```

***

### clientSecret

```php
private string $clientSecret
```

***

### market

```php
private string $market
```

***

### cacheTtl

```php
private int $cacheTtl
```

***

## Methods

### __construct

```php
public __construct(): mixed
```

***

### searchArtists

```php
public searchArtists(string $name, int $limit = 10): array
```

**Parameters:**

| Parameter | Type       | Description |
|-----------|------------|-------------|
| `$name`   | **string** |             |
| `$limit`  | **int**    |             |

***

### searchAlbums

Search albums on Spotify by title, optionally narrowed by artist name.

```php
public searchAlbums(string $title, ?string $artist = null, int $limit = 10, int $offset = 0): array
```

- Without $artist : free-text search (Spotify looks in every field).
- With $artist    : uses the field filters album:"..." artist:"...".
- /search is capped at 10 results per call (page with $offset).

**Parameters:**

| Parameter | Type        | Description |
|-----------|-------------|-------------|
| `$title`  | **string**  |             |
| `$artist` | **?string** |             |
| `$limit`  | **int**     |             |
| `$offset` | **int**     |             |

***

### buildAlbumQuery

Builds the "q" parameter. Double quotes are removed from user input
so they cannot break the album:"..." artist:"..." filters.

```php
private buildAlbumQuery(string $title, ?string $artist): string
```

**Parameters:**

| Parameter | Type        | Description |
|-----------|-------------|-------------|
| `$title`  | **string**  |             |
| `$artist` | **?string** |             |

***

### searchArtistAlbums

```php
public searchArtistAlbums(string $artistId, ?int $offset = 0, ?int $limit = 10): mixed
```

**Parameters:**

| Parameter   | Type       | Description |
|-------------|------------|-------------|
| `$artistId` | **string** |             |
| `$offset`   | **?int**   |             |
| `$limit`    | **?int**   |             |

***

### getArtist

```php
public getArtist(string $id): array
```

**Parameters:**

| Parameter | Type       | Description |
|-----------|------------|-------------|
| `$id`     | **string** |             |

***

### searchAlbumById

```php
public searchAlbumById(string $id): array
```

**Parameters:**

| Parameter | Type       | Description |
|-----------|------------|-------------|
| `$id`     | **string** |             |

***

### albumTracks

```php
public albumTracks(string $id, int $limit = 50, int $offset = 0): array
```

**Parameters:**

| Parameter | Type       | Description |
|-----------|------------|-------------|
| `$id`     | **string** |             |
| `$limit`  | **int**    |             |
| `$offset` | **int**    |             |

***

### requestToken

```php
private requestToken(): string
```

***

### getToken

```php
private getToken(): string
```

***

### get

```php
private get(string $path, array $query = [], bool $canRetry = true): array
```

**Parameters:**

| Parameter   | Type       | Description |
|-------------|------------|-------------|
| `$path`     | **string** |             |
| `$query`    | **array**  |             |
| `$canRetry` | **bool**   |             |

***
