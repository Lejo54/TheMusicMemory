<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\UserController;
use App\Http\Middleware\AuthenticateMyUser;
use App\Http\Controllers\AlbumController;

/*
|--------------------------------------------------------------------------
| Routes web
|--------------------------------------------------------------------------
| Toutes ces routes appartiennent au groupe de middleware « web ».
|
| Trois zones :
|  1. Pages publiques (connexion, inscription) ;
|  2. Zone connectée, préfixe /user, protégée par AuthenticateMyUser ;
|  3. Endpoints JSON /spotify/*.
*/

// ---- 1. Pages publiques ----------------------------------------------------
Route::view('/', 'signin');
Route::view('/signin', 'signin')->name('view_signin');
Route::view('/signup', 'signup')->name('view_signup');
Route::view('/termsofservices', 'termsofservices')->name('view_terms');

// TODO [S3] Ajouter ->middleware('throttle:5,1') sur ces deux POST contre le brute force.
Route::post('/authenticate', [UserController::class, 'connect'])->name('user_authenticate');
Route::post('/adduser', [UserController::class, 'create'])->name('user_adduser');

// ---- 2. Zone connectée -----------------------------------------------------
Route::prefix('user')->middleware(AuthenticateMyUser::class)->group(function () {
	Route::view('/account', 'account')->name('view_account');
	Route::view('/settings', 'settings')->name('view_settings');
	Route::view('/wishlist', 'wishlist')->name('view_wishlist');

	// TODO [B4] Les vues friends.blade et wishlist.blade utilisent route('view_songs') et
	//            route('view_friends'), qui ne sont définies nulle part : RouteNotDefinedException.
	//            Route::view('/songs', 'songs')->name('view_songs');
	//            Route::view('/friends', 'friends')->name('view_friends');

	// Pages avec données (contrôleur)
	Route::get('/search', [AlbumController::class, 'searchGlobal'])->name('search');

	// TODO [S6] Valider les paramètres d'URL, ex. ->where('albumId', '[A-Za-z0-9]{22}').
	Route::get('/albums/{albumId}', [AlbumController::class, 'searchOneAlbum'])->name('view_album');
	Route::get('/artists/{artistId}', [AlbumController::class, 'searchArtistAlbums'])->name('view_artist');

	// TODO [B5] Le groupe a déjà le préfixe « user » : ces URL deviennent /user/user/addalbum/{id}.
	//            Ça fonctionne via route(), mais c'est involontaire : retirer « /user » ici.
	Route::post('/user/addalbum/{albumId}', [UserController::class, 'addAlbum'])->name('add_album');
	Route::post('/user/deletealbum/{albumId}', [UserController::class, 'deleteAlbum'])->name('delete_album');

	// Endpoint JSON appelé par carrousel.js
	Route::get('/collection', [UserController::class, 'getUserCollection'])->name('user_collection');
	Route::post('/changepassword', [UserController::class, 'updatePassword'])->name('user_changepassword');
	Route::delete('/deleteuser', [UserController::class, 'delete'])->name('user_deleteuser');
	Route::post('/signout', [UserController::class, 'disconnect'])->name('user_signout');
});

// ---- 3. Endpoints JSON Spotify ---------------------------------------------
// TODO [S2] Ces routes sont PUBLIQUES, sans authentification ni limite de débit : n'importe qui peut
//            consommer ton quota Spotify. Les protéger (middleware + throttle) ou les supprimer,
//            car les vues n'en ont pas besoin.
Route::prefix('spotify')->group(function () {
	Route::get('artists', [AlbumController::class, 'searchArtists']);

	// TODO [B4] AlbumController::artistAlbums() n'existe pas : erreur 500 à l'appel.
	//            (searchArtistAlbums() renvoie une vue, pas du JSON.)
	Route::get('artists/{id}/albums', [AlbumController::class, 'artistAlbums']);

	// TODO [B4] AlbumController::album() n'existe pas non plus.
	Route::get('albums/{id}', [AlbumController::class, 'album']);
	Route::get('albums', [AlbumController::class, 'searchAlbums']);
});