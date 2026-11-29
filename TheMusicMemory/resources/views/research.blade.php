@extends('layouts.mainLayout')

@section('title', 'La recherche')

@section('content')

    @error('q')
        <p style="color:red">{{ $message }}</p>
    @enderror

    <h1>Résultats pour « {{ $q }} »</h1>

    <h2>Artistes</h2>
    <ul>
        @forelse ($artists as $artist)
            <li>
                @if ($artist['image'])
                    <img src="{{ $artist['image'] }}" width="64" alt="{{ $artist['name'] }}">
                @endif
                <a href="{{ $artist['spotify_url'] }}" target="_blank" rel="noopener">
                    {{ $artist['name'] }}
                </a>
            </li>
        @empty
            <li>Aucun artiste trouvé.</li>
        @endforelse
    </ul>
    <p>BLEEEEEEEEEEEEEHHHHHHHH</p>

@endsection