@extends('layouts.mainLayout')

@section('title', 'Signup')

@section('content')

	<div class="container h-100">
		<div class="row d-flex justify-content-center align-items-center h-100">
			<div class="col-12 col-md-9 col-lg-7 col-xl-6">
				<div class="card" style="border-radius: 15px;">
					<div class="card-body p-5">
						<h1 class="text-center mb-5">Create an account</h1>

						<form action="{{ route('user_adduser') }}" method="post">
							@csrf
							<div data-mdb-input-init class="form-outline mb-4">
								<input type="text" id="login" name="login" required autofocus class="form-control form-control-lg" />
								<label class="form-label" for="login">Login</label>
							</div>

							@foreach (['password' => 'Password', 'confirm' => 'Repeat your password'] as $field => $label)
								<div data-mdb-input-init class="form-outline mb-4">
									<input type="password" id="{{ $field }}" name="{{ $field }}" required autocomplete="new-password"
										class="form-control form-control-lg" />
									<label class="form-label" for="{{ $field }}">{{ $label }}</label>
								</div>
							@endforeach

							<div class="d-flex justify-content-end mb-4">
								<button type="button" data-toggle-password="password confirm"
									class="btn btn-link text-muted shadow-none p-0" aria-label="Show password"
									aria-controls="password confirm">
									<svg class="eye-closed" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
										stroke-width="2" stroke-linecap="round" aria-hidden="true">
										<path d="M2 10c3 4 6 6 10 6s7-2 10-6M5 13l-2 3M9.5 15.5 9 19M14.5 15.5l.5 3.5M19 13l2 3" />
									</svg>
									<svg class="eye-open d-none" width="24" height="24" viewBox="0 0 24 24" fill="none"
										stroke="currentColor" stroke-width="2" aria-hidden="true">
										<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
										<circle cx="12" cy="12" r="3" />
									</svg>
								</button>
							</div>

							<div class="form-check d-flex justify-content-center mb-5">
								<input class="form-check-input me-2" type="checkbox" value="" id="form2Example3cg" />
								<label class="form-check-label" for="form2Example3g">
									I agree all statements in <a href="{{ route('view_terms') }}" class="text-body"><u>Terms of
											service</u></a>
								</label>
							</div>

							<div class="d-flex justify-content-center">
								<button type="submit" data-mdb-button-init data-mdb-ripple-init
									class="btn btn-primary  btn-lg ">Register</button>
							</div>

							<p class="text-center text-muted mt-5 mb-0">Already have an account? <a href="{{ route('view_signin') }}"
									class="fw-bold text-body"><u>Login
										here</u></a></p>

						</form>

					</div>
				</div>
			</div>
		</div>
	</div>
@endsection