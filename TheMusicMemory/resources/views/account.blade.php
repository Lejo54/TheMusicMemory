@extends('layouts.mainLayout')

@section('title', 'Ma collection')

@push('head')
	<link href="{{ asset('css/carrousel.css') }}" rel="stylesheet">
@endpush

@section('content')

	<header class="mb-4">
		<h1 class="tmm-page-title">{{ request()->user()->login }}'s collection</h1>
	</header>
	@php($albums = session('collection', []))
	<section class="tmm-carousel" data-carousel data-albums='@json($albums)'>
		<div class="tmm-carousel__stage" data-stage></div>
		<div class="tmm-caption" data-caption></div>
		<div class="tmm-carousel__nav">
			<button class="btn btn-outline-secondary" data-prev aria-label="Précédent">‹</button>
			<button class="btn btn-outline-secondary" data-next aria-label="Suivant">›</button>
		</div>
	</section>

@endsection

@push('scripts')
	<script src="{{ asset('js/carrousel.js') }}"></script>
@endpush