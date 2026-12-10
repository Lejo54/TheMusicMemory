<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;

use RuntimeException;
class UserDatabase
{
    private const API_URL = 'https://themusicmemory-api.toki2tofu.workers.dev';
    private string $APItoken;
    private int $cacheTtl = 3600;
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        $this->APItoken = (string) config('services.themusicmemory.token');
    }

    private function checkLogin(string $l)
    {
        return strlen($l) >= 5;
    }
    private function specialChars(string $str)
    {
        return preg_match('/[^a-zA-Z0-9]/', $str) > 0;
    }
    private function checkPassword(string $p)
    {
        return strlen($p) >= 12 && $this->specialChars($p);
    }

    public function createUser(string $login, string $pwd)
    {
        if (!$this->checkLogin($login)) {
            throw new Exception("Login invalid: Minimum 5 characters !");
        }
        if (!$this->checkPassword($pwd)) {
            throw new Exception("Password invalid: Minimum 12 characters, 1 capital letter, 1 special character and 1 number !");
        }

        try {
            $this->post("/signup", ['login' => $login, 'password' => $pwd, 'recoveryEmail' => 'test@email.com'])->json();
        } catch (RequestException $e) {
            if ($e->response->status() === 401) {
                return null;
            }
            throw $e;
        }
    }

    public function connectUser(string $login, string $pwd)
    {
        try {
            return $this->post('/signin', ['login' => $login, 'password' => $pwd])->json();
        } catch (RequestException $e) {
            if ($e->response->status() === 401) {
                return null;
            }
            throw $e;
        }
    }

    public function changePassword(string $jwt, string $newPwd)
    {
        if (!$this->checkPassword($newPwd)) {
            throw new Exception("Password invalid: Minimum 12 characters, 1 capital letter, 1 special character and 1 number !");
        }

        try {
            return $this->patch('/me', ['password' => $newPwd], $jwt);
        } catch (RequestException $e) {
            if ($e->response->status() === 401) {
                Log::warning('API change password 401', ['message' => $e->response->json('message')]);
                return null;
            }
            throw $e;
        }
    }

    public function addAlbumToCollection(string $jwt, string $albumId)
    {
        try {
            return $this->post('/me/albums', ['albumId' => $albumId], $jwt)->json();
        } catch (RequestException $e) {
            if ($e->response->status() === 401) {
                return null;
            }
            throw $e;
        }
    }

    public function deleteAlbumFromCollection(string $jwt, string $albumId)
    {
        try {
            return $this->delete('/me/albums/' . $albumId, jwt: $jwt)->json();
        } catch (RequestException $e) {
            if ($e->response->status() === 401) {
                return null;
            }
            throw $e;
        }
    }

    private function collectionKey(string $jwt): string
    {
        return 'user:collection:' . hash('sha256', $jwt);
    }

    public function getUserCollection(string $jwt, bool $toRefresh = false): ?array
    {
        $key = $this->collectionKey($jwt);

        if (!$toRefresh) {
            $cached = Cache::get($key);
            if (is_array($cached)) {
                return $cached;
            }
        }

        try {
            $data = $this->get('/me/albums', jwt: $jwt)->json();
        } catch (RequestException $e) {
            if ($e->response->status() === 401) {
                Cache::forget($this->collectionKey($jwt));
                return null;
            }
            throw $e;
        }

        if (!is_array($data)) {
            return null;
        }

        Cache::put($key, $data, $this->cacheTtl);

        return $data;
    }
    private function client(?string $jwt = null): PendingRequest
    {
        $client = Http::withHeaders(['X-API-Key' => $this->getToken()])
            ->acceptJson()
            ->timeout(15);

        return $jwt ? $client->withToken($jwt) : $client;
    }
    private function post(string $path, ?array $data = [], ?string $jwt = null)
    {
        return $this->client($jwt)->post(self::API_URL . $path, $data)->throw();
    }
    private function get(string $path, array $query = [], ?string $jwt = null)
    {
        return $this->client($jwt)->get(self::API_URL . $path, $query)->throw();
    }
    private function delete(string $path, ?array $data = [], ?string $jwt = null)
    {
        return $this->client($jwt)->delete(self::API_URL . $path, $data)->throw();
    }

    private function patch(string $path, ?array $data = [], string $jwt)
    {
        return $this->client($jwt)->patch(self::API_URL . $path, $data)->throw();
    }
    private function getToken(): string
    {
        if ($this->APItoken === '') {
            throw new RuntimeException('API key TheMusicMemory not found in config.');
        }

        return $this->APItoken;
    }
}
