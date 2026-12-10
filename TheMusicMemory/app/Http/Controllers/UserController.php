<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Services\UserDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

use App\Services\CatalogClient;

class UserController extends Controller
{
	/**************************************************************************
	 * Connect a user with login and password.
	 */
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
			if ($result === null) {
				return to_route('view_signin')->with('message', 'Wrong login or password !');
			}
		} catch (\Exception $e) {
			return to_route('view_signin')->with('message', "Error !" . $e->getMessage() . "Try again.");
		}


		$token = $result['token'] ?? null;
		$user = $result['user'] ?? null;
		if (!is_string($token) || !is_array($user)) {
			Log::error('Signin: unexpected API response', [
				'type' => gettype($result),
				'keys' => is_array($result) ? array_keys($result) : null,
			]);

			return to_route('view_signin')->with('message', 'Service unavailable. Try later.');
		}

		$request->session()->regenerate();
		$request->session()->put([
			'user_token' => $result['token'],
			'user' => Arr::only($result['user'], ['id', 'login']),
		]);

		$api = new UserDatabase;
		$data = $api->getUserCollection($request->session()->get('user_token'), false);

		$collection = $this->collectionData($data);

		$request->session()->put('collection', $collection);
		return to_route('view_account');
	}

	/**************************************************************************
	 * Create a new user.
	 */
	public function create(Request $request)
	{
		if (!$request->filled(['login', 'password', 'confirm']))
			return to_route('view_signup')->with('message', "Some POST data are missing.");

		$data = $request->validate([
			'login' => ['required', 'string', 'max:100'],
			'password' => ['required', 'string', 'max:100'],
			'confirm' => ['required', 'string', 'max:100'],
		]);

		if ($data['password'] !== $data['confirm'])
			return to_route('view_signup')->with('message', "The two passwords differ.");

		try {
			$api = new UserDatabase;
			$api->createUser($data['login'], $data['password']);
		} catch (\Exception $e) {
			return to_route('view_signup')->with('message', "Account creation failed. " . $e->getMessage() . " Try again.");
		}

		return to_route('view_signin')->with('message', "Account created! Now, signin.");
	}

	/**************************************************************************
	 * Update the password of the connected user.
	 */
	public function updatePassword(Request $request)
	{
		if (!$request->filled(['newpassword', 'confirmpassword']))
			return to_route('view_settings')->with('message', "Some POST data are missing.");

		if ($request->newpassword != $request->confirmpassword)
			return to_route('view_settings')->with('message', "Error: passwords are different.");

		try {
			$api = new UserDatabase;
			$api->changePassword($request->session()->get('user_token'), $request->newpassword);
		} catch (\Exception $e) {
			return to_route('view_settings')->with('message', "Password modification failed. Try again.");
		}

		return to_route('view_account')->with('message', "Password successfully updated.");
	}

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
	public function addAlbum(Request $request, string $albumId)
	{
		try {
			$api = new UserDatabase;
			$api->addAlbumToCollection($request->session()->get('user_token'), $albumId);
			$data = $api->getUserCollection($request->session()->get('user_token'), true);
			$collection = $this->collectionData($data);
			$request->session()->put('collection', $collection);
		} catch (\Exception $e) {
			return to_route('view_account')->with('message', "Failed to add album !" . $e->getMessage() . " Try again or later.");
		}
		return to_route('view_account')->with('message', "Album successfully added to the collection!");
	}

	public function deleteAlbum(Request $request, string $albumId)
	{
		try {
			$api = new UserDatabase;
			$api->deleteAlbumFromCollection($request->session()->get('user_token'), $albumId);
			$data = $api->getUserCollection($request->session()->get('user_token'), true);
			$collection = $this->collectionData($data);
			$request->session()->put('collection', $collection);
		} catch (\Exception $e) {
			return to_route('view_account')->with('message', "Failed to delete album !" . $e->getMessage() . " Try again or later.");
		}
		return to_route('view_account')->with('message', "album successfully deleted from the collection!");
	}

	public function getUserCollection(Request $request)
	{
		try {
			$api = new UserDatabase;
			$data = $api->getUserCollection($request->session()->get('user_token'), false);

			$collection = $this->collectionData($data);

			$request->session()->put('collection', $collection);
			return response()->json($collection);
		} catch (\Exception $e) {
			report($e);
			return response()->json(['error' => 'Failed to fetch collection.'], 500);
		}
	}

	/**************************************************************************
	 * Delete the connected user.
	 */
	public function delete(Request $request)
	{
		try {
			$request->user()->delete();
		} catch (\Exception $e) {
			return to_route('view_account')->with('message', "Account deletion failed. Try again.");
		}

		$request->session()->flush();

		return to_route('view_signin')->with('message', "Account successfully deleted.");
	}

	/**************************************************************************
	 * Disconnect the connected user.
	 */
	public function disconnect(Request $request)
	{
		$request->session()->invalidate();
		$request->session()->regenerateToken();
		return to_route('view_signin');
	}
}
