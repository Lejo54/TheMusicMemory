@extends('layouts.mainLayout')

@section('title', $artist['name'] ?? 'Artiste')

@section('content')

    @php
        $items = $discography['items'] ?? [];
        $limit = 10;
        $total = $discography['total'] ?? 0;
        $typeLabels = ['album' => 'Album', 'compilation' => 'Compilation', 'single' => 'Single'];
    @endphp

    <section class="tmm-results" aria-labelledby="artist-title">
        <div class="container">

            {{-- En-tête artiste --}}
            <div class="row g-0 align-items-center mb-5">
                <div class="col-12 col-md-3 text-center mb-4 mb-md-0">
                    @if ($artist['image'])
                        <img class="tmm-tile__img mx-auto" src="{{ $artist['image'] }}"
                             alt="Photo de {{ $artist['name'] }}">
                    @else
                        <span class="tmm-tile__img tmm-tile__img--empty mx-auto" aria-hidden="true"></span>
                    @endif
                </div>

                <div class="col-12 col-md-9 ps-md-4 text-center text-md-start">
                    <p class="text-uppercase small tmm-subtle mb-1">Artiste</p>
                    <h1 id="artist-title" class="tmm-page-title">{{ $artist['name'] }}</h1>

                    <div class="d-flex flex-wrap gap-2 justify-content-center justify-content-md-start mb-3">
                        @foreach (array_slice($artist['genres'], 0, 4) as $genre)
                            <span class="badge text-bg-secondary">{{ $genre }}</span>
                        @endforeach
                        <span class="badge text-bg-secondary">
                            {{ $total }} {{ Str::plural('sortie', $total) }}
                        </span>
                    </div>

                    @if ($artist['spotify_url'])
                        <a href="{{ $artist['spotify_url'] }}" target="_blank" rel="noopener noreferrer"
                           class="btn btn-outline-secondary">Ouvrir sur Spotify</a>
                    @endif
                </div>
            </div>

            {{-- Discographie --}}
            <h2 class="tmm-section-title">Discographie</h2>

            @if (!empty($items))
                <div class="row g-4 row-cols-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-5">
                    @foreach ($items as $album)
                        <div class="col">
                            <a href="{{ route('view_album', $album['id']) }}" class="tmm-tile tmm-album">
                                <span class="tmm-album__sleeve">
                                    <span class="tmm-album__disc" aria-hidden="true"></span>
                                    @if ($album['image'])
                                        <img class="tmm-tile__img" src="{{ $album['image'] }}"
                                             alt="Pochette de {{ $album['name'] }}" loading="lazy">
                                    @else
                                        <span class="tmm-tile__img tmm-tile__img--empty" aria-hidden="true"></span>
                                    @endif
                                </span>
                                <span class="tmm-tile__name">{{ $album['name'] }}</span>
                                <span class="tmm-tile__meta">
                                    {{ $album['year'] }}
                                    · {{ $typeLabels[$album['type']] ?? 'Album' }}
                                    @if ($album['total_tracks'])
                                        · {{ $album['total_tracks'] }} {{ Str::plural('piste', $album['total_tracks']) }}
                                    @endif
                                </span>
                            </a>
                        </div>
                    @endforeach
                </div>

                {{-- Pagination --}}
                @if ($offset > 0 || $discography['has_more'])
                    <nav class="d-flex justify-content-center gap-3 mt-5" aria-label="Pagination de la discographie">
                        @if ($offset > 0)
                            <a class="btn btn-outline-secondary"
                               href="{{ route('view_artist', ['artistId' => $artist['id'], 'offset' => max($offset - $limit, 0)]) }}">
                                ← Précédent
                            </a>
                        @endif
                        @if ($discography['has_more'])
                            <a class="btn btn-primary"
                               href="{{ route('view_artist', ['artistId' => $artist['id'], 'offset' => $offset + $limit]) }}">
                                Suivant →
                            </a>
                        @endif
                    </nav>
                @endif
            @else
                <p class="tmm-subtle">Aucune sortie trouvée pour cet artiste.</p>
            @endif
        </div>
    </section>

@endsection