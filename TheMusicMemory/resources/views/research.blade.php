@extends('layouts.mainLayout')

@section('title', 'La recherche')

@section('content')

	@error('q')
		<p class="text-danger">{{ $message }}</p>
	@enderror

	<h1 class="tmm-page-title">Results for « {{ $q }} »</h1>

	{{-- ARTISTES --}}
	<section class="tmm-results" aria-labelledby="artists-title">
		<h2 id="artists-title" class="tmm-section-title text-center mb-5">Artists</h2>

		@if ($artists->isNotEmpty())
			<div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-4">
				@foreach ($artists as $artist)
					<div class="col">
						<a class="tmm-tile" href="#" target="_blank" rel="noopener noreferrer">
							@if ($artist['image'])
								<img class="tmm-tile__img" src="{{ $artist['image'] }}" alt="" loading="lazy">
							@else
								<span class="tmm-tile__img tmm-tile__img--empty" aria-hidden="true"></span>
							@endif
							<p class="tmm-tile__name">{{ $artist['name'] }}</p>
						</a>
					</div>
				@endforeach
			</div>
		@else
			<p class="tmm-subtle text-center">No artist found</p>
		@endif
	</section>

{{-- ALBUMS (pochette + vinyle qui sort au survol) --}}
    <section class="tmm-results" aria-labelledby="albums-title">
        <h2 id="albums-title" class="tmm-section-title text-center mb-5">Albums</h2>

        @if ($albums->isNotEmpty())
            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-4">
                @foreach ($albums as $album)
                    <div class="col">
                        <a class="tmm-tile tmm-album" href="{{ route('search_one', $album['id'])}}" target="_blank" rel="noopener noreferrer">
                            <span class="tmm-album__sleeve">
                                <span class="tmm-album__disc" aria-hidden="true"></span>
                                @if ($album['image'])
                                    <img class="tmm-tile__img" src="{{ $album['image'] }}" alt="" loading="lazy">
                                @else
                                    <span class="tmm-tile__img tmm-tile__img--empty" aria-hidden="true"></span>
                                @endif
                            </span>
                            <span class="tmm-tile__name">{{ $album['name'] }}</span>
                            <span class="tmm-tile__meta">{{ $album['artist_name'] }}</span>
                        </a>
                    </div>
                @endforeach
            </div>
        @else
            <p class="tmm-subtle text-center">No album found</p>
        @endif
    </section>
@endsection