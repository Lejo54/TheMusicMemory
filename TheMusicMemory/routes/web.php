<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\UserController;
use App\Http\Middleware\AuthenticateMyUser;
use App\Http\Controllers\AlbumController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::view('/', 'signin');
Route::view('/signin', 'signin')->name('view_signin');
Route::view('/signup', 'signup')->name('view_signup');
Route::post('/authenticate', [UserController::class, 'connect'])->name('user_authenticate');
Route::post('/adduser', [UserController::class, 'create'])->name('user_adduser');

Route::prefix('user')->middleware(AuthenticateMyUser::class)->group(function () {
	Route::view('/account', 'account')->name('view_account');
	Route::view('/settings', 'settings')->name('view_settings');
	Route::view('/wishlist', 'wishlist')->name('view_wishlist');

	// Pages avec données (contrôleur)
	Route::get('/search', [AlbumController::class, 'searchGlobal'])->name('search');
	Route::get('/albums/{albumId}', [AlbumController::class, 'searchOneAlbum'])->name('view_album');
	Route::get('/artists/{artistId}', [AlbumController::class, 'searchArtistAlbums'])->name('view_artist');

	Route::post('/user/addalbum/{albumId}', [UserController::class, 'addAlbum'])->name('add_album');
	Route::post('/user/deletealbum/{albumId}', [UserController::class, 'deleteAlbum'])->name('delete_album');
	Route::get('/collection', [UserController::class, 'getUserCollection'])->name('user_collection');
	Route::post('/changepassword', [UserController::class, 'updatePassword'])->name('user_changepassword');
	Route::delete('/deleteuser', [UserController::class, 'delete'])->name('user_deleteuser');
	Route::post('/signout', [UserController::class, 'disconnect'])->name('user_signout');
});

Route::prefix('spotify')->group(function () {
	Route::get('artists', [AlbumController::class, 'searchArtists']);
	Route::get('artists/{id}/albums', [AlbumController::class, 'artistAlbums']);
	Route::get('albums/{id}', [AlbumController::class, 'album']);
	Route::get('albums', [AlbumController::class, 'searchAlbums']);
});