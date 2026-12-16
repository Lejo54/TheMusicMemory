<?php

namespace App\Http\Controllers;

use Closure;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Log;
use RuntimeException;

use App\Services\CatalogClient;
use App\Services\UserDatabase;

/**
 * Pages et endpoints liés au catalogue : recherche, fiche album, fiche artiste.
 *
 * Les méthodes qui renvoient une vue (searchGlobal, searchOneAlbum,
 * searchArtistAlbums) passent par {@see self::respond()} pour intercepter
 * les erreurs Spotify. Les autres renvoient directement du JSON.
 */
class AlbumController extends Controller
{
    /**
     * @param CatalogClient $spotify Client du catalogue, injecté par le conteneur Laravel
     */
    public function __construct(private readonly CatalogClient $spotify)
    {
    }

    /**
     * Recherche globale (artistes + albums) et affichage de la page de résultats.
     *
     * Si l'utilisateur est connecté, récupère aussi sa collection pour
     * afficher « ✓ / − » sur les albums déjà possédés.
     *
     * @param  Request $request Champs : q (2..100 car.), offset (0..990, optionnel)
     * @return \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
     *         Vue « research », ou retour arrière avec l'erreur Spotify
     */
    public function searchGlobal(Request $request)
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
            'offset' => ['nullable', 'integer', 'min:0', 'max:990'],
        ]);

        $response = $this->respond(fn() => [
            'artists' => $this->spotify->searchArtists($data['q']),
            'albums' => $this->spotify->searchAlbums(
                $data['q'],
                null,
                10,
                (int) ($data['offset'] ?? 0)
            ),
        ]);

        // On redécode le JsonResponse pour récupérer le tableau
        // TODO [Q4] respond() renvoie un JsonResponse qu'on redécode ici : passer par une exception ou un résultat typé.
        $payload = $response->getData(true);

        if ($response->getStatusCode() >= 400) {
            return to_route('view_account')->with('message', "Failed to reach album API ! Try later.");
        }

        // IDs des albums déjà possédés (reste vide si l'utilisateur n'est pas connecté)
        $owned = [];
        if ($token = $request->session()->get('user_token')) {
            try {
                $collection = (new UserDatabase)->getUserCollection($request->session()->get('user')['login'], $token, true);

                $owned = collect($collection['albums'] ?? [])
                    ->pluck('albumId')
                    ->filter()
                    ->values()
                    ->all();
            } catch (\Exception $e) {
                // Pas bloquant : on affiche simplement les « + », mais on garde une trace
                Log::warning('Collection fetch failed', ['message' => $e->getMessage()]);
            }
        }

        return view('research', [
            'q' => $data['q'],
            'artists' => collect($payload['data']['artists'] ?? []),
            'albums' => collect($payload['data']['albums'] ?? []),
            'owned' => $owned,
        ]);
    }

    /**
     * Endpoint JSON : recherche d'artistes par nom.
     *
     * @param  Request $request Champ : name (2..100 car.)
     * @return JsonResponse {"data": [...]} ou {"error": "..."} avec le code 502
     */
    public function searchArtists(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        return $this->respond(fn() => $this->spotify->searchArtists($data['name']));
    }

    /**
     * Endpoint JSON : recherche d'albums par titre, avec artiste optionnel.
     *
     * @param  Request $request Champs : title (2..100), artist (max 100, optionnel), offset (0..990, optionnel)
     * @return JsonResponse {"data": [...]} ou {"error": "..."} avec le code 502
     */
    public function searchAlbums(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:100'],
            'artist' => ['nullable', 'string', 'max:100'],
            'offset' => ['nullable', 'integer', 'min:0', 'max:990'],
        ]);

        return $this->respond(fn() => $this->spotify->searchAlbums(
            $data['title'],
            $data['artist'] ?? null,
            10,
            (int) ($data['offset'] ?? 0)
        ));
    }

    /**
     * Affiche la fiche d'un album avec ses pistes.
     *
     * @param  string $albumId ID Spotify de l'album
     * @return \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
     */
    public function searchOneAlbum(Request $request, string $albumId)
    {
        $response = $this->respond(fn() => $this->spotify->searchAlbumById($albumId));

        $payload = $response->getData(true);

        if ($response->getStatusCode() >= 400) {
            return to_route('view_account')->with('message', "Failed to reach album API ! Try later.");
        }

        return view('album', [
            'album' => collect($payload['data'] ?? []),
            'isOwned' => $this->isOwned($request->session()->get('user_token'), $request->session()->get('user')['login'], $albumId)
        ]);
    }

    /**
     * Affiche la fiche d'un artiste et une page de sa discographie.
     *
     * @param  Request $request  Champ : offset (0..990, optionnel)
     * @param  string  $artistId ID Spotify de l'artiste
     * @return \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
     */
    public function searchArtistAlbums(Request $request, string $artistId)
    {
        $data = $request->validate([
            'offset' => ['nullable', 'integer', 'min:0', 'max:990'],
        ]);
        $offset = (int) ($data['offset'] ?? 0);

        $response = $this->respond(fn() => [
            'artist' => $this->spotify->getArtist($artistId),
            'discography' => $this->spotify->searchArtistAlbums($artistId, $offset, 10),
        ]);

        $payload = $response->getData(true);

        if ($response->getStatusCode() >= 400) {
            return to_route('view_account')->with('message', "Failed to reach album API ! Try later.");
        }

        return view('artist', [
            'artist' => $payload['data']['artist'],
            'discography' => $payload['data']['discography'],
            'offset' => $offset,
        ]);
    }

    /**
     * Centralise la gestion des erreurs du catalogue.
     *
     * @param  Closure $callback Appel au catalogue à exécuter
     * @return JsonResponse {"data": ...} en cas de succès,
     *                      {"error": "..."} avec le code 502 sinon
     */
    private function respond(Closure $callback): JsonResponse
    {
        try {
            return response()->json(['data' => $callback()]);
        } catch (HttpClientException | RuntimeException $e) {
            // On logge le message mais pas l'exception entière (peut contenir des données d'authentification)
            Log::warning('Spotify error', ['class' => $e::class, 'message' => $e->getMessage()]);

            return response()->json(
                ['error' => 'Service Spotify momentanément indisponible.'],
                502
            );
        }
    }

    /**
     * Vérifie si un album est présent dans la collection d'un utilisateur
     *
     * @param  string $userToken Token de l'utilisateur connecté
     * @param  string $userId Identifiant de l'utilisateur
     * @param  string $albumId Identifiant de l'album à vérifier
     * @return bool true si il est présent dans sa collection, false sinon
     */
    private function isOwned(string $userToken, string $userId, string $albumId): bool
    {
        $isOwned = false;
        if ($token = $userToken) {
            try {
                $collection = (new UserDatabase)->getUserCollection($userId, $token, true);

                $isOwned = collect($collection['albums'] ?? [])
                    ->pluck('albumId')
                    ->filter()
                    ->contains($albumId);


            } catch (\Exception $e) {
                Log::warning('Collection fetch failed', ['message' => $e->getMessage()]);
                throw new Exception("Collection fetch failed");
            }
        }
        return $isOwned;
    }
}