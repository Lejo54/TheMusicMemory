<!DOCTYPE html>
<html lang="fr" data-bs-theme="dark">

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>@yield('title', 'Accueil') – The Music Memory</title>

	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Caprasimo&family=Instrument+Sans:wght@400;500;600&display=swap"
		rel="stylesheet">
	{{-- Précharge le fond --}}
	<link rel="preload" as="image" href="{{ asset('css/background-compressed.jpg') }}" fetchpriority="high">
	<link rel="preload" as="image" href="/chemin/vers/cursor/Pink-cursor.png">
	<link rel="preload" as="image" href="/chemin/vers/cursor/Pink-pointer.png">

	{{-- Bootstrap + feuille de style surcharge --}}
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="{{ asset('css/style.css') }}" rel="stylesheet">
	@stack('head')
</head>

<body>
	<a class="visually-hidden-focusable" href="#contenu">Aller au contenu</a>

	{{-- Fixe sur toutes les pages --}}
	@include('shared.navbar')

	{{-- Seule cette zone change d'une page à l'autre --}}
	<main id="contenu" class="tmm-main container-xxl">
		@yield('content')
	</main>

	@include('shared.message')

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
	<script src="{{ asset('js/app.js') }}"></script>
	@stack('scripts')
</body>

</html>