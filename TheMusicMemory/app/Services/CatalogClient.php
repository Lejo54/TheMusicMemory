<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Summary of CatalogClient
 * All the route for the Catalogue API (here spotify)
 */
class CatalogClient
{
    private const API_URL = 'https://api.spotify.com/v1';
    private const TOKEN_URL = 'https://accounts.spotify.com/api/token';
    private const TOKEN_KEY = 'spotify:access_token';

    private string $clientId;
    private string $clientSecret;
    private string $market;
    private int $cacheTtl;

    public function __construct()
    {
        $this->clientId = (string) config('services.spotify.client_id');
        $this->clientSecret = (string) config('services.spotify.client_secret');
        $this->market = (string) config('services.spotify.market', 'CA');
        $this->cacheTtl = (int) config('services.spotify.cache_ttl', 3600); // 1 h : temp cache 
    }


    public function searchArtists(string $name, int $limit = 10): array
    {
        $limit = min(max($limit, 1), 10);
        $key = 'spotify:search-artist:' . md5(mb_strtolower($name)) . ":{$limit}:{$this->market}";

        return Cache::remember($key, $this->cacheTtl, function () use ($name, $limit) {
            $data = $this->get('/search', [
                'q' => $name,
                'type' => 'artist',
                'limit' => $limit,
            ]);

            return collect($data['artists']['items'] ?? [])->map(fn(array $a) => [
                'id' => $a['id'],
                'name' => $a['name'],
                'genres' => $a['genres'] ?? [],
                'image' => $a['images'][0]['url'] ?? null, // the biggest to display
                'spotify_url' => $a['external_urls']['spotify'] ?? null,
            ])->all();
        });
    }

    /**
     * Search albums on Spotify by title, optionally narrowed by artist name.
     *
     * - Without $artist : free-text search (Spotify looks in every field).
     * - With $artist    : uses the field filters album:"..." artist:"...".
     * - /search is capped at 10 results per call (page with $offset).
     *
     * 
     */
    public function searchAlbums(string $title, ?string $artist = null, int $limit = 10, int $offset = 0): array
    {
        $limit = min(max($limit, 1), 10);
        $offset = min(max($offset, 0), 1000 - $limit); // conservative: offset + limit <= 1000

        $query = $this->buildAlbumQuery($title, $artist);
        $key = 'spotify:search-album:' . md5(mb_strtolower($query)) . ":{$limit}:{$offset}:{$this->market}";

        return Cache::remember($key, $this->cacheTtl, function () use ($query, $limit, $offset) {
            $data = $this->get('/search', [
                'q' => $query,
                'type' => 'album',
                'limit' => $limit,
                'offset' => $offset,
                'market' => $this->market,
            ]);

            return collect($data['albums']['items'] ?? [])->map(fn(array $a) => [
                'id' => $a['id'],
                'name' => $a['name'],
                'image' => $a['images'][0]['url'] ?? null, // the biggest to display
                'spotify_url' => $a['external_urls']['spotify'] ?? null,
                'artist_name' => $a['artists']['name'] ?? null,
                'artist_id' => $a['artists'][0]['id'] ?? null,
                'year' => explode('-', $a['release_date'])[0],
            ])->all();
        });
    }

    /**
     * Builds the "q" parameter. Double quotes are removed from user input
     * so they cannot break the album:"..." artist:"..." filters.
     */
    private function buildAlbumQuery(string $title, ?string $artist): string
    {
        $clean = fn(string $value) => trim(str_replace('"', '', $value));

        $title = $clean($title);
        $artist = $artist !== null ? $clean($artist) : '';

        return $artist === ''
            ? $title
            : 'album:"' . $title . '" artist:"' . $artist . '"';
    }

    public function searchArtistAlbums(string $artistId, ?int $offset = 0, ?int $limit = 10)
    {
        $limit = min(max($limit, 1), 10);
        $offset = max($offset, 0);
        $include = "album,compilation";

        $key = "spotify:artist-albums:{$artistId}:{$include}:{$limit}:{$offset}:{$this->market}";
        $url = "/artists/" . $artistId . "/albums";

        return Cache::remember($key, $this->cacheTtl, function () use ($url, $limit, $offset, $include) {
            $data = $this->get($url, [
                'include_groups' => $include,
                'limit' => $limit,
                'offset' => $offset,
                'market' => $this->market,
            ]);

            return [
                'total' => $data['total'] ?? 0,
                'has_more' => !empty($data['next']),
                'items' => collect($data['items'] ?? [])->map(fn(array $a) => [
                    'id' => $a['id'],
                    'name' => $a['name'],
                    'image' => $a['images'][0]['url'] ?? null,   // la plus large
                    'spotify_url' => $a['external_urls']['spotify'] ?? null,
                    'artist_name' => $a['artists'][0]['name'] ?? null,
                    'artist_id' => $a['artists'][0]['id'] ?? null,
                    'year' => isset($a['release_date']) ? explode('-', $a['release_date'])[0] : null,
                    'total_tracks' => $a['total_tracks'] ?? null,
                    'type' => $a['album_type'] ?? null,
                ])->all(),
            ];
        });


    }

    public function getArtist(string $id): array
{
    $key = 'spotify:artist:' . $id;

    return Cache::remember($key, $this->cacheTtl, function () use ($id) {
        $a = $this->get('/artists/' . rawurlencode($id));

        return [
            'id'          => $a['id'],
            'name'        => $a['name'],
            'genres'      => $a['genres'] ?? [],
            'image'       => $a['images'][0]['url'] ?? null,
            'spotify_url' => $a['external_urls']['spotify'] ?? null,
        ];
    });
}

    public function searchAlbumById(string $id): array
    {
        $key = 'spotify:album:' . $id . ':' . $this->market;
        $tracks = $this->albumTracks($id);

        return Cache::remember($key, $this->cacheTtl, function () use ($id, $tracks) {
            $a = $this->get('/albums/' . rawurlencode($id), ['market' => $this->market]);
            return [
                'id' => $a['id'],
                'name' => $a['name'],
                'image' => $a['images'][0]['url'] ?? null,
                'spotify_url' => $a['external_urls']['spotify'] ?? null,
                'artist_name' => $a['artists'][0]['name'] ?? null,
                'artist_id' => $a['artists'][0]['id'] ?? null,
                'artist_url' => $a['artists'][0]['external_urls']['spotify'] ?? null,
                'date' => $a['release_date'] ?? null,
                'total_tracks' => $a['total_tracks'] ?? 0,
                'tracks' => $tracks
            ];
        });
    }

    public function albumTracks(string $id, int $limit = 50, int $offset = 0): array
    {
        $limit = min(max($limit, 1), 50);
        $offset = max($offset, 0);
        $key = "spotify:album-tracks:{$id}:{$limit}:{$offset}:{$this->market}";

        return Cache::remember($key, $this->cacheTtl, function () use ($id, $limit, $offset) {
            $data = $this->get('/albums/' . rawurlencode($id) . '/tracks', [
                'limit' => $limit,
                'offset' => $offset,
                'market' => $this->market,
            ]);

            return [
                'total' => $data['total'] ?? 0,
                'has_more' => !empty($data['next']),
                'items' => collect($data['items'] ?? [])->map(fn(array $t) => [
                    'id' => $t['id'],
                    'disc' => $t['disc_number'] ?? 1,
                    'number' => $t['track_number'],
                    'title' => $t['name'],
                    'duration_ms' => $t['duration_ms'],
                ])->all(),
            ];
        });
    }

    /* 
    |---------------------------------------------------------------------
    |  Authentification and API access
    | ------------------------------------------------------------------ */
    private function requestToken(): string
    {
        $response = Http::asForm()
            ->withBasicAuth($this->clientId, $this->clientSecret)
            ->timeout(10)
            ->post(self::TOKEN_URL, ['grant_type' => 'client_credentials'])
            ->throw();

        $token = $response->json('access_token');

        if (!$token) {
            throw new RuntimeException('Spotify : token absent de la réponse.');
        }

        $ttl = max(60, (int) $response->json('expires_in', 3600) - 60); //token exprire before real time (60 s before)
        Cache::put(self::TOKEN_KEY, $token, $ttl);

        return $token;
    }
    private function getToken(): string
    {
        return Cache::get(self::TOKEN_KEY) ?? $this->requestToken();
    }

    private function get(string $path, array $query = [], bool $canRetry = true): array
    {
        $response = Http::withToken($this->getToken())
            ->acceptJson()
            ->timeout(15)
            ->get(self::API_URL . $path, $query);

        if ($canRetry && $response->status() === 401) {
            Cache::forget(self::TOKEN_KEY);

            return $this->get($path, $query, false);
        }

        if ($canRetry && $response->status() === 429) {
            sleep(min(10, max(1, (int) $response->header('Retry-After'))));

            return $this->get($path, $query, false);
        }

        return $response->throw()->json();
    }
}