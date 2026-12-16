@extends('layouts.mainLayout')

@section('title', $album['name'] ?? 'Album')

@section('content')

    @php
        $items = $album['tracks']['items'] ?? [];
        $year = !empty($album['date']) ? substr($album['date'], 0, 4) : null;

        $fmt = function (int $ms): string {
            $s = intdiv($ms, 1000);
            return sprintf('%d:%02d', intdiv($s, 60), $s % 60);
        };

        $totalMs = collect($items)->sum('duration_ms');
        $discs = collect($items)->groupBy('disc');
    @endphp

    <section class="tmm-results" aria-labelledby="tracks-title">
        <h2 id="tracks-title" class="visually-hidden">Pistes de {{ $album['name'] }}</h2>

        <div class="container">
            <div class="card tmm-album-card border-0 mx-auto">

                {{-- En-tête --}}
                <div class="row g-0 align-items-center tmm-album-card__head p-4">
                    <div class="col-12 col-md-4 text-center mb-4 mb-md-0">
                        <span class="tmm-album__sleeve d-inline-block">
                            <span class="tmm-album__disc" aria-hidden="true"></span>
                            @if ($album['image'])
                                <img class="tmm-tile__img rounded shadow" src="{{ $album['image'] }}"
                                    alt="Pochette de {{ $album['name'] }}">
                            @else
                                <span class="tmm-tile__img tmm-tile__img--empty" aria-hidden="true"></span>
                            @endif
                        </span>
                    </div>

                    <div class="col-12 col-md-8 ps-md-4 text-center text-md-start">
                        <p class="text-uppercase small tmm-subtle mb-1">Album</p>
                        <h1 class="display-6 fw-bold mb-2">{{ $album['name'] }}</h1>

                        <p class="mb-3 fs-5">
                            @if (!empty($album['artist_url']))
                                <a href="{{ $album['artist_url'] }}" target="_blank" rel="noopener noreferrer"
                                    class="text-decoration-none fw-semibold">{{ $album['artist_name'] }}</a>
                            @else
                                <span class="fw-semibold">{{ $album['artist_name'] }}</span>
                            @endif
                        </p>

                        <div class="d-flex flex-wrap gap-2 justify-content-center justify-content-md-start">
                            @if ($year)
                                <span class="badge rounded-pill text-bg-secondary">{{ $year }}</span>
                            @endif
                            <span class="badge rounded-pill text-bg-secondary">
                                {{ $album['total_tracks'] }} {{ Str::plural('piste', $album['total_tracks']) }}
                            </span>
                            @if ($totalMs > 0)
                                <span class="badge rounded-pill text-bg-secondary">{{ $fmt($totalMs) }}</span>
                            @endif
                        </div>

                        @php
                            $albumId = $album['id'] ?? basename((string) ($album['url'] ?? ''));
                        @endphp

                        <div
                            class="d-flex flex-wrap align-items-center gap-2 mt-3 justify-content-center justify-content-md-start">
                            @if (session()->has('user') && $isOwned)
                                <span class="badge text-bg-success fs-6" role="img"
                                    aria-label="« {{ $album['name'] }} » est déjà dans ta collection">✓ Dans ta
                                    collection</span>

                                <form method="POST" action="{{ route('delete_album', $albumId) }}">
                                    @csrf
                                    <button class="btn btn-outline-danger btn-sm" type="submit"
                                        aria-label="Retirer « {{ $album['name'] }} » de ma collection">− Retirer</button>
                                </form>
                            @elseif (session()->has('user'))
                                <form method="POST" action="{{ route('add_album', $albumId) }}">
                                    @csrf
                                    <button class="btn btn-primary btn-sm" type="submit"
                                        aria-label="Ajouter « {{ $album['name'] }} » à ma collection">+ Ajouter</button>
                                </form>
                            @else
                                <a class="btn btn-primary btn-sm" href="{{ route('view_signin') }}"
                                    aria-label="Connecte-toi pour ajouter « {{ $album['name'] }} » à ta collection">+
                                    Ajouter</a>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Pistes --}}
                <div class="card-body px-4 pb-4">
                    @if (!empty($items))
                        @foreach ($discs as $discNumber => $discTracks)
                            @if ($discs->count() > 1)
                                <h3 class="h6 text-uppercase tmm-subtle mt-4 mb-2">Disque {{ $discNumber }}</h3>
                            @endif

                            <ol class="list-unstyled mb-0 tmm-tracklist">
                                @foreach ($discTracks as $track)
                                    <li class="tmm-track d-flex align-items-center py-2 px-2 border-bottom">
                                        <span class="tmm-track__num tmm-subtle text-end me-3">{{ $track['number'] }}</span>
                                        <span class="flex-grow-1 text-truncate">{{ $track['title'] }}</span>
                                        <span class="tmm-subtle ms-3">{{ $fmt($track['duration_ms']) }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        @endforeach

                        @if ($album['tracks']['has_more'])
                            <p class="tmm-subtle text-center mt-3 mb-0">
                                {{ $album['tracks']['total'] }} pistes au total, seules les {{ count($items) }}
                                premières sont affichées.
                            </p>
                        @endif
                    @else
                        <p class="tmm-subtle text-center mb-0">Aucune piste trouvée</p>
                    @endif
                </div>
            </div>
        </div>
    </section>

@endsection