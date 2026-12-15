<?php

namespace App\Http\Controllers;

use Closure;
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
            // TODO [B7] respond() écrit la clé 'error', pas 'message' : le message par défaut s'affiche toujours.
            // TODO [L9] La page précédente n'affiche pas les erreurs (seule research.blade le fait) ;
            //            un rafraîchissement peut aussi créer une boucle de redirection.
            return back()->withErrors(['q' => $payload['message'] ?? 'Erreur lors de la recherche Spotify.']);
        }

        // IDs des albums déjà possédés (reste vide si l'utilisateur n'est pas connecté)
        $owned = [];
        if ($token = $request->session()->get('user_token')) {
            try {
                // TODO [B9] Le 2e argument est nommé $toRefresh mais true = « utiliser le cache 1 h ».
                //            Rien n'invalide ce cache après un ajout/suppression : le ✓ est faux pendant 1 h.
                // TODO [Q2] new UserDatabase au lieu d'une injection de dépendance (comme CatalogClient).
                $collection = (new UserDatabase)->getUserCollection($token, true);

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

        // TODO [L11] La route est protégée par AuthenticateMyUser alors que research.blade et la navbar
        //             gèrent un visiteur non connecté : l'une de ces deux logiques est morte.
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
    public function searchOneAlbum(string $albumId)
    {
        $response = $this->respond(fn() => $this->spotify->searchAlbumById($albumId));

        $payload = $response->getData(true);

        if ($response->getStatusCode() >= 400) {
            // TODO [B7] Mauvaise clé : respond() écrit 'error', pas 'message'.
            // TODO [L9] album.blade n'affiche pas $errors : l'utilisateur ne verra aucun message.
            return back()->withErrors(['q' => $payload['message'] ?? 'Erreur lors de la recherche Spotify.']);
        }

        return view('album', [
            'album' => collect($payload['data'] ?? [])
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
            // Ici la clé 'error' est la bonne (contrairement à searchGlobal / searchOneAlbum).
            // TODO [L9] artist.blade n'affiche pas $errors : message invisible.
            return back()->withErrors(['q' => $payload['error'] ?? 'Erreur lors de la recherche Spotify.']);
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

    // TODO [B4] web.php référence AlbumController::artistAlbums() et ::album(), qui n'existent pas ici.
}