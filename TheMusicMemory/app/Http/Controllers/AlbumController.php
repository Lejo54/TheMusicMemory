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

class AlbumController extends Controller
{

    public function __construct(private readonly CatalogClient $spotify)
    {
    }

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

        $payload = $response->getData(true);

        if ($response->getStatusCode() >= 400) {
            return back()->withErrors(['q' => $payload['message'] ?? 'Erreur lors de la recherche Spotify.']);
        }

        $owned = [];
        if ($token = $request->session()->get('user_token')) {
            try {
                $collection = (new UserDatabase)->getUserCollection($token,true);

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
    public function searchArtists(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        return $this->respond(fn() => $this->spotify->searchArtists($data['name']));
    }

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

    public function searchOneAlbum(string $albumId)
    {
        $response = $this->respond(fn() => $this->spotify->searchAlbumById($albumId));

        $payload = $response->getData(true);

        if ($response->getStatusCode() >= 400) {
            return back()->withErrors(['q' => $payload['message'] ?? 'Erreur lors de la recherche Spotify.']);
        }

        return view('album', [
            'album' => collect($payload['data'] ?? [])
        ]);
    }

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
            return back()->withErrors(['q' => $payload['error'] ?? 'Erreur lors de la recherche Spotify.']);
        }

        return view('artist', [
            'artist' => $payload['data']['artist'],
            'discography' => $payload['data']['discography'],
            'offset' => $offset,
        ]);
    }

    /**
     * Centralize error management
     * @param Closure $callback
     * @return JsonResponse
     */
    private function respond(Closure $callback): JsonResponse
    {
        try {
            return response()->json(['data' => $callback()]);
        } catch (HttpClientException | RuntimeException $e) {
            // Put message on log but not entire (can have auth data)
            Log::warning('Spotify error', ['class' => $e::class, 'message' => $e->getMessage()]);

            return response()->json(
                ['error' => 'Service Spotify momentanément indisponible.'],
                502
            );
        }
    }
}
