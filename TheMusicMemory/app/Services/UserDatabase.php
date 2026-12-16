<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;

use RuntimeException;

/**
 * Client de l'API TheMusicMemory (comptes utilisateurs et collections).
 *
 * Deux niveaux d'authentification :
 *  - une clé d'API applicative (en-tête X-API-Key), toujours envoyée ;
 *  - le JWT de l'utilisateur (Bearer), envoyé pour les routes /me.
 *
 * Convention : quand l'API répond 401, la plupart des méthodes retournent
 * null au lieu de lever l'exception. L'appelant DOIT tester ce null.
 */
class UserDatabase
{
    private string $API_URL;

    /** Clé d'API applicative (config services.themusicmemory.token). */
    private string $APItoken;

    /** Durée de vie du cache de collection, en secondes. */
    private int $cacheTtl = 3600;

    /**
     * Charge la clé d'API depuis la configuration.
     */
    public function __construct()
    {
        $this->API_URL=(string) config('services.themusicmemory.url');
        $this->APItoken = (string) config('services.themusicmemory.token');
    }

    /**
     * Vérifie la longueur du login.
     *
     * @param  string $l Login saisi
     * @return bool Vrai si le login a au moins 5 caractères
     */
    private function checkLogin(string $l)
    {
        return strlen($l) >= 5;
    }

    /**
     * Indique si la chaîne contient au moins un caractère non alphanumérique.
     *
     * @param  string $str Chaîne à tester
     * @return bool
     */
    private function specialChars(string $str)
    {
        return preg_match('/[^a-zA-Z0-9]/', $str) > 0;
    }

    /**
     * Vérifie la politique de mot de passe.
     *
     * @param  string $p Mot de passe saisi
     * @return bool Vrai si >= 12 caractères avec un caractère spécial
     */
    private function checkPassword(string $p)
    {
        return strlen($p) >= 12 && $this->specialChars($p);
    }

    /**
     * Crée un compte utilisateur.
     *
     * @param  string $login Login (>= 5 caractères)
     * @param  string $pwd   Mot de passe (voir {@see self::checkPassword()})
     * @return null|void null si l'API répond 401, rien sinon
     * @throws Exception Si le login ou le mot de passe est invalide
     * @throws RequestException Si l'API répond une autre erreur 4xx/5xx
     */
    public function createUser(string $login, string $pwd)
    {
        if (!$this->checkLogin($login)) {
            throw new Exception("Login invalid: Minimum 5 characters !");
        }
        if (!$this->checkPassword($pwd)) {
            throw new Exception("Password invalid: Minimum 12 characters, 1 capital letter, 1 special character and 1 number !");
        }

        try {
            $this->post("/signup", ['login' => $login, 'password' => $pwd])->json();
        } catch (RequestException $e) {
            if ($e->response->status() === 401) {
                throw new Exception("Account creation failed !");
            }
            throw $e;
        }
    }

    /**
     * Authentifie un utilisateur.
     *
     * @param  string $login Login
     * @param  string $pwd   Mot de passe
     * @return array{token:string, user:array{id:mixed, login:string}}|null
     *         Les données de session, ou null si identifiants incorrects (401)
     * @throws RequestException Si l'API répond une autre erreur 4xx/5xx
     */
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

    /**
     * Change le mot de passe de l'utilisateur connecté.
     *
     * @param  string $jwt    JWT de l'utilisateur
     * @param  string $newPwd Nouveau mot de passe
     * @return \Illuminate\Http\Client\Response|null null si l'API répond 401
     * @throws Exception Si le mot de passe est invalide
     * @throws RequestException Si l'API répond une autre erreur 4xx/5xx
     */
    // FIXME [S5] Aucune confirmation du mot de passe actuel avant le changement.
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
                throw new Exception("Failed to update password !");
            }
            throw $e;
        }
    }

    /**
     * Ajoute un album à la collection de l'utilisateur.
     *
     * @param  string $jwt     JWT de l'utilisateur
     * @param  string $albumId ID Spotify de l'album
     * @return array|null Réponse de l'API, ou null si 401
     * @throws RequestException Si l'API répond une autre erreur 4xx/5xx
     */
    public function addAlbumToCollection(string $jwt, string $albumId)
    {
        try {
            return $this->post('/me/albums', ['albumId' => $albumId], $jwt)->json();
        } catch (RequestException $e) {
            if ($e->response->status() === 401) {
                throw new Exception("Failed to add album to the collection!");
            }
            throw $e;
        }
    }

    /**
     * Retire un album de la collection de l'utilisateur.
     *
     * @param  string $jwt     JWT de l'utilisateur
     * @param  string $albumId ID Spotify de l'album
     * @return array|null Réponse de l'API, ou null si 401
     * @throws RequestException Si l'API répond une autre erreur 4xx/5xx
     */
    public function deleteAlbumFromCollection(string $jwt, string $albumId)
    {
        try {
            // FIXME [S6] $albumId est concaténé dans le chemin sans rawurlencode.
            return $this->delete('/me/albums/' . $albumId, jwt: $jwt)->json();
        } catch (RequestException $e) {
            if ($e->response->status() === 401) {
                throw new Exception("Failed to delete album from the collection!");
            }
            throw $e;
        }
    }

    /**
     * Récupère la collection de l'utilisateur.
     *
     * @param  string $userId    Identifiant de l'utilisateur
     * @param  string $jwt       JWT de l'utilisateur
     * @param  bool   $toRefresh ATTENTION : nom trompeur. true = passer par le cache (1 h),
     *                           false = appeler l'API à chaque fois.
     * @return array{albums?:list<array{albumId:string}>}|null null si 401
     * @throws RequestException Si l'API répond une autre erreur 4xx/5xx
     */
    public function getUserCollection(string $userId, string $jwt, bool $toRefresh)
    {
        $key = "user:collection" . $userId;
        try {
            // FIXME [B9] $toRefresh est inversé (true => cache). De plus, rien n'invalide ce cache après
            //            addAlbumToCollection() / deleteAlbumFromCollection() : données périmées jusqu'à 1 h.
            //            Ajouter Cache::forget($key) dans ces deux méthodes.
            if (!$toRefresh)
                return Cache::remember($key, $this->cacheTtl, function () use ($jwt) {
                    $data = $this->get('/me/albums', jwt: $jwt)->json();
                    return $data;
                });
            $data= $this->get('/me/albums', jwt: $jwt)->json();
        } catch (RequestException $e) {
            if ($e->response->status() === 401) {
                Cache::forget("user:collection" . $userId);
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

    // FIXME [B8] Aucune méthode de suppression de compte : UserController::delete() appelle
    //            $request->user()->delete(), qui n'existe pas dans cette architecture (pas de guard Laravel).

    /**
     * Construit une requête HTTP avec la clé d'API (et le JWT si fourni).
     *
     * @param  string|null $jwt JWT de l'utilisateur (optionnel)
     * @return PendingRequest
     */
    private function client(?string $jwt = null): PendingRequest
    {
        $client = Http::withHeaders(['X-API-Key' => $this->getToken()])
            ->acceptJson()
            ->timeout(15);

        return $jwt ? $client->withToken($jwt) : $client;
    }

    /**
     * POST vers l'API (lève une exception sur 4xx/5xx).
     *
     * @param  string      $path Chemin relatif
     * @param  array|null  $data Corps JSON
     * @param  string|null $jwt  JWT de l'utilisateur (optionnel)
     * @return \Illuminate\Http\Client\Response
     */
    private function post(string $path, ?array $data = [], ?string $jwt = null)
    {
        return $this->client($jwt)->post($this->API_URL . $path, $data)->throw();
    }

    /**
     * GET vers l'API (lève une exception sur 4xx/5xx).
     *
     * @param  string      $path  Chemin relatif
     * @param  array       $query Paramètres de requête
     * @param  string|null $jwt   JWT de l'utilisateur (optionnel)
     * @return \Illuminate\Http\Client\Response
     */
    private function get(string $path, array $query = [], ?string $jwt = null)
    {
        return $this->client($jwt)->get($this->API_URL . $path, $query)->throw();
    }

    /**
     * DELETE vers l'API (lève une exception sur 4xx/5xx).
     *
     * @param  string      $path Chemin relatif
     * @param  array|null  $data Corps JSON
     * @param  string|null $jwt  JWT de l'utilisateur (optionnel)
     * @return \Illuminate\Http\Client\Response
     */
    private function delete(string $path, ?array $data = [], ?string $jwt = null)
    {
        return $this->client($jwt)->delete($this->API_URL . $path, $data)->throw();
    }

    /**
     * PATCH vers l'API (lève une exception sur 4xx/5xx).
     *
     * @param  string     $path Chemin relatif
     * @param  array|null $data Corps JSON
     * @param  string     $jwt  JWT de l'utilisateur
     * @return \Illuminate\Http\Client\Response
     */
    // FIXME [Syn1] Paramètre optionnel ($data) placé avant un paramètre requis ($jwt) : déprécié depuis PHP 8.
    private function patch(string $path, ?array $data = [], string $jwt)
    {
        return $this->client($jwt)->patch($this->API_URL . $path, $data)->throw();
    }

    /**
     * Retourne la clé d'API applicative.
     *
     * @return string
     * @throws RuntimeException Si la clé n'est pas configurée
     */
    private function getToken(): string
    {
        if ($this->APItoken === '') {
            throw new RuntimeException('API key TheMusicMemory not found in config.');
        }

        return $this->APItoken;
    }
}