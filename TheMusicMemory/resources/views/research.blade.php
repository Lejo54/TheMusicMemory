@extends('layouts.mainLayout')

@section('title', 'La recherche')

@section('content')

	@error('q')
		<p class="text-danger">{{ $message }}</p>
	@enderror

	@if (session('message'))
		<p class="tmm-flash" role="status">{{ session('message') }}</p>
	@endif

	<h1 class="tmm-page-title">Results for « {{ $q }} »</h1>

	{{-- ALBUMS --}}
	<section class="tmm-results" aria-labelledby="albums-title">
		<h2 id="albums-title" class="tmm-section-title text-center mb-5">Albums</h2>

		@if ($albums->isNotEmpty())
			<div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-4">
				@foreach ($albums as $album)
					@php
						// L'id Spotify est le dernier segment de l'URL de l'album si le service ne le fournit pas
						$albumId = $album['id'] ?? basename((string) ($album['url'] ?? ''));

						// $owned = ids des albums déjà dans la collection (passé par le contrôleur)
						$isOwned = in_array($albumId, $owned ?? [], true);
					@endphp

					<div class="col">
						<div class="tmm-album">
							<a class="tmm-tile tmm-album" href="{{ route('view_album', $album['id'])}}" rel="noopener noreferrer">
								<span class="tmm-album__sleeve">
									<span class="tmm-album__disc" aria-hidden="true"></span>
									@if (!empty($album['image']))
										<img class="tmm-tile__img" src="{{ $album['image'] }}" alt="" loading="lazy">
									@else
										<span class="tmm-tile__img tmm-tile__img--empty" aria-hidden="true"></span>
									@endif
								</span>
								<span class="tmm-tile__name">{{ $album['name'] }}</span>
								<span class="tmm-tile__meta">{{ $album['artist'] ?? '' }}@if (!empty($album['year'])) ·
								{{ $album['year'] }}@endif</span>
							</a>

							{{-- Bouton "+" : UserController::addAlbum (POST). Non connecté -> page de connexion --}}
							@if (session()->has('user') && $isOwned)
								<span class="tmm-album__add tmm-add--owned" role="img"
									aria-label="« {{ $album['name'] }} » is already in your collection"
									title="Already in your collection">✓</span>
								<form class="tmm-album__add" method="POST" action="{{ route('delete_album', $albumId) }}">
									@csrfg
									<button class="btn btn-primary tmm-add" type="submit"
										aria-label="Delete « {{ $album['name'] }} » from my collection"
										title="Delete from my collection">-</button>
								</form>
							@elseif (session()->has('user'))
								<form class="tmm-album__add" method="POST" action="{{ route('add_album', $albumId) }}">
									@csrf
									<button class="btn btn-primary tmm-add" type="submit"
										aria-label="Add « {{ $album['name'] }} » to my collection"
										title="Add to my collection">+</button>
								</form>
							@else
								<a class="btn btn-primary tmm-add tmm-album__add" href="{{ route('view_signin') }}"
									aria-label="Log in to add « {{ $album['name'] }} » to your collection"
									title="Log in to add to your collection">+</a>
							@endif
						</div>
					</div>
				@endforeach
			</div>
		@else
			<p class="tmm-subtle text-center">No album found</p>
		@endif
	</section>

	{{-- ARTISTES --}}
	<section class="tmm-results" aria-labelledby="artists-title">
		<h2 id="artists-title" class="tmm-section-title text-center mb-5">Artists</h2>

		@if ($artists->isNotEmpty())
			<div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-4">
				@foreach ($artists as $artist)
					<div class="col">
						<a class="tmm-tile" href="{{ route('view_artist', $artist['id'])}}" rel="noopener noreferrer">
							@if (!empty($artist['image']))
								<img class="tmm-tile__img" src="{{ $artist['image'] }}" alt="" loading="lazy">
							@else
								<span class="tmm-tile__img tmm-tile__img--empty" aria-hidden="true"></span>
							@endif
							<span class="tmm-tile__name">{{ $artist['name'] }}</span>
						</a>
					</div>
				@endforeach
			</div>
		@else
			<p class="tmm-subtle text-center">No artist found</p>
		@endif
	</section>

@endsection