<?php

namespace App\Http\Controllers;

use ErrorException;
use Illuminate\Http\Request;

use App\Services\UserDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

use App\Services\CatalogClient;
use Exception;
use Ramsey\Collection\Collection;

/**
 * Gestion des comptes et de la collection d'albums.
 *
 * L'authentification n'utilise PAS le guard Laravel : la session contient
 * « user_token » (JWT de l'API) et « user » (id + login).
 *
 * Les retours utilisateur passent par un message flash : ->with('message', ...)
 * affiché par le partial shared/message.blade.php.
 */
class UserController extends Controller
{
	/**
	 * Connecte un utilisateur avec son login et son mot de passe.
	 *
	 * @param  Request $request Champs : login, password (max 100 car. chacun)
	 * @return \Illuminate\Http\RedirectResponse Vers « view_account » en cas de succès,
	 *         sinon vers « view_signin » avec un message
	 */
	// TODO [S3] Route /authenticate sans throttle : brute force possible (->middleware('throttle:5,1')).
	public function connect(Request $request)
	{
		if (!$request->filled(['login', 'password']))
			return to_route('view_signin')->with('message', "Some POST data are missing.");

		$data = $request->validate([
			'login' => ['required', 'string', 'max:100'],
			'password' => ['required', 'string', 'max:100'],
		]);

		try {
			$api = new UserDatabase;
			$result = $api->connectUser($data['login'], $data['password']);
			// connectUser() renvoie null quand l'API répond 401 = identifiants incorrects
			if ($result === null) {
				return to_route('view_signin')->with('message', 'Wrong login or password !');
			}
		} catch (\Exception $e) {
			return to_route('view_signin')->with('message', "Error. Try again.".$e->getMessage());
		}

		$token = $result['token'] ?? null;
		$user = $result['user'] ?? null;

		// Réponse inattendue de l'API : on logge la structure (sans les valeurs) et on abandonne
		if (!is_string($token) || !is_array($user)) {
			Log::error('Signin: unexpected API response', [
				'type' => gettype($result),
				'keys' => is_array($result) ? array_keys($result) : null,
			]);

			return to_route('view_signin')->with('message', 'Service unavailable. Try later.');
		}

		// Nouvel identifiant de session après login : protège contre la fixation de session
		$request->session()->regenerate();
		$request->session()->put([
			'user_token' => $result['token'],
			'user' => Arr::only($result['user'], ['id', 'login']),
		]);

		$api = new UserDatabase;
		$data = $api->getUserCollection($user['login'], $token, false);

		$collection = $this->collectionData($data);

		$request->session()->put('collection', $collection);
		return to_route('view_account');
	}

	/**
	 * Crée un nouveau compte.
	 *
	 * @param  Request $request Champs : login, password, confirm
	 * @return \Illuminate\Http\RedirectResponse Vers « view_signin » en cas de succès,
	 *         sinon vers « view_signup » avec un message
	 */
	// TODO [S3] Route /adduser sans throttle : création de comptes en masse possible.
	public function create(Request $request)
	{
		if (!$request->filled(['login', 'password', 'confirm']))
			return to_route('view_signup')->with('message', "Some POST data are missing.");

		$data = $request->validate([
			'login' => ['required', 'string', 'max:100'],
			'password' => ['required', 'string', 'max:100'],
			'confirm' => ['required', 'string', 'max:100'],
		]);

		// Comparaison stricte (!==) : bon réflexe, à reprendre dans updatePassword()
		if ($data['password'] !== $data['confirm'])
			return to_route('view_signup')->with('message', "The two passwords differ.");

		try {
			$api = new UserDatabase;
			$api->createUser($data['login'], $data['password']);
		} catch (\Exception $e) {
			return to_route('view_signup')->with('message', "Account creation failed.".$e->getMessage()." Try again.");
		}

		// TODO [Syn2] signup.blade : la case « Terms of service » n'a ni name ni required,
		//              les conditions ne sont donc jamais vraiment acceptées.
		return to_route('view_signin')->with('message', "Account created! Now, signin.");
	}

	/**
	 * Met à jour le mot de passe de l'utilisateur connecté.
	 *
	 * @param  Request $request Champs : newpassword, confirmpassword
	 * @return \Illuminate\Http\RedirectResponse
	 */
	// TODO [S5] Aucune confirmation du mot de passe actuel.
	public function updatePassword(Request $request)
	{
		if (!$request->filled(['newpassword', 'confirmpassword']))
			return to_route('view_settings')->with('message', "Some POST data are missing.");

		if ($request->newpassword !== $request->confirmpassword)
			return to_route('view_settings')->with('message', "Error: passwords are different.");

		try {
			$api = new UserDatabase;
			$api->changePassword($request->session()->get('user_token'), $request->newpassword);
		} catch (\Exception $e) {
			return to_route('view_settings')->with('message', "Password modification failed.".$e->getMessage()." Try again.");
		}

		return to_route('view_account')->with('message', "Password successfully updated.");
	}

	/**
	 * Ajoute un album à la collection de l'utilisateur connecté.
	 *
	 * @param  Request $request
	 * @param  string  $albumId ID Spotify de l'album
	 * @return \Illuminate\Http\RedirectResponse
	 */
	public function addAlbum(Request $request, string $albumId)
	{
		try {
			$api = new UserDatabase;
			$api->addAlbumToCollection($request->session()->get('user_token'), $albumId);
			$data = $api->getUserCollection($request->session()->get('user')['login'], $request->session()->get('user_token'), true);
			$collection = $this->collectionData($data);
			$request->session()->put('collection', $collection);
		} catch (\Exception $e) {
			return to_route('view_account')->with('message', "Failed to add album !".$e->getMessage()." Try again or later.");
		}
		return to_route('view_account')->with('message', "Album successfully added to the collection!");
	}

	/**
	 * Retire un album de la collection de l'utilisateur connecté.
	 *
	 * @param  Request $request
	 * @param  string  $albumId ID Spotify de l'album
	 * @return \Illuminate\Http\RedirectResponse
	 */
	public function deleteAlbum(Request $request, string $albumId)
	{
		try {
			$api = new UserDatabase;
			$api->deleteAlbumFromCollection($request->session()->get('user_token'), $albumId);
			$data = $api->getUserCollection($request->session()->get('user')['login'], $request->session()->get('user_token'), true);
			$collection = $this->collectionData($data);
			$request->session()->put('collection', $collection);
		} catch (\Exception $e) {
			return to_route('view_account')->with('message', "Failed to delete album !".$e->getMessage()." Try again or later.");
		}
		return to_route('view_account')->with('message', "album successfully deleted from the collection!");
	}

	/**
	 * Retourne en JSON la collection de l'utilisateur, enrichie avec le catalogue.
	 * Consommé par public/js/carrousel.js.
	 *
	 * @param  Request $request
	 * @return \Illuminate\Http\JsonResponse Liste d'albums
	 *         [{id, title, image, artist, year, tracks, url}] ou {"error": "..."} avec le code 500
	 */
	public function getUserCollection(Request $request)
	{
		try {
			$api = new UserDatabase;
			$data = $api->getUserCollection($request->session()->get('user_token'), $request->session()->get('user_token'), false);
			$catalog = app(CatalogClient::class);

			$albums = collect($data['albums'] ?? [])->map(function ($row) use ($catalog) {
				try {
					// TODO [P1] N+1 : 1 appel searchAlbumById() par album, chacun faisant 2 requêtes
					//            Spotify (album + pistes). 50 albums = 100 appels, risque de 429.
					//            Utiliser GET /albums?ids=... (20 par appel) sans les pistes.
					$a = $catalog->searchAlbumById($row['albumId']);
				} catch (\Exception $e) {
					throw new Exception("Undefined albums !");
				}
				return [
					'id' => $a['id'],
					'title' => $a['name'],
					'image' => $a['image'],
					'artist' => $a['artist_name'],
					// release_date peut valoir « 1999 », « 1999-05 » ou « 1999-05-03 » : on garde l'année
					'year' => substr((string) ($a['date'] ?? ''), 0, 4),
					'tracks' => $a['total_tracks'],
					'url' => route('view_album', ['albumId' => $a['id']]),
				];
			})->filter()->values(); // retire les null et réindexe (sinon JSON objet au lieu de tableau)
			return response()->json($albums);
		} catch (\Exception $e) {
			report($e);
			return response()->json(['error' => 'Failed to fetch collection.'], 500);
		}
	}

	/**
	 * Supprime le compte de l'utilisateur connecté.
	 *
	 * @param  Request $request
	 * @return \Illuminate\Http\RedirectResponse
	 */
	public function delete(Request $request)
	{
		try {
			// TODO delete à refaire
			// TODO [S5] Aucune confirmation du mot de passe avant la suppression.
			$api = new UserDatabase;
			$api->changePassword($request->session()->get('user_token'), "deleted");

			$request->session()->invalidate();
			$request->session()->regenerateToken();

			return to_route('view_signin')->with('message', "Account successfully deleted! Why did you do that :'(");
		} catch (\Exception $e) {
			return to_route('view_account')->with('message', "Account deletion failed. Try again.");
		}
	}

	/**
	 * Déconnecte l'utilisateur.
	 *
	 * @param  Request $request
	 * @return \Illuminate\Http\RedirectResponse Vers « view_signin »
	 */
	public function disconnect(Request $request)
	{
		$request->session()->invalidate();
		$request->session()->regenerateToken();
		return to_route('view_signin');
	}

	/**
	 * Refactor les données brut
	 *
	 * @param  array $data Donnée brut 
	 * @return Collection Donnée refactor
	 */
	private function collectionData(array $data)
	{
		$catalog = app(CatalogClient::class);
		$collection = collect($data['albums'] ?? [])->map(function ($row) use ($catalog) {
			try {
				$a = $catalog->searchAlbumById($row['albumId']);
			} catch (\Exception $e) {
				return null;
			}
			return [
				'id' => $a['id'],
				'title' => $a['name'],
				'image' => $a['image'],
				'artist' => $a['artist_name'],
				'year' => substr((string) ($a['date'] ?? ''), 0, 4),
				'tracks' => $a['total_tracks'],
				'url' => route('view_album', ['albumId' => $a['id']]),
			];
		})->filter()->values();

		return $collection;

	}
}