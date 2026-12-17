@extends('layouts.mainLayout')

@section('title', 'Signin')

@section('content')

	<div class="container h-100">
		<div class="row d-flex justify-content-center align-items-center h-100">
			<div class="col-12 col-md-9 col-lg-7 col-xl-6">
				<div class="card" style="border-radius: 15px;">
					<div class="card-body p-5">
						<h1 class="text-center mb-5">Login</h1>

						<form action="{{ route('user_authenticate') }}" method="post">
							@csrf
							<div data-mdb-input-init class="form-outline mb-4">
								<input type="text" id="login" name="login" class="form-control form-control-lg" />
								<label class="form-label" for="login" required autofocus>Login</label>
							</div>

							<div data-mdb-input-init class="form-outline mb-4">
								<input type="password" id="password" name="password" class="form-control form-control-lg pe-5"
									autocomplete="current-password" required />
								<label class="form-label" for="password">Password</label>

								<button type="button" data-toggle-password="password"
									class="btn btn-link position-absolute top-50 end-0 translate-middle-y text-muted shadow-none px-3"
									style="z-index: 5" aria-label="Show password" aria-controls="password">
									<svg class="eye-closed" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
										stroke-width="2" stroke-linecap="round" aria-hidden="true">
										<path d="M2 10c3 4 6 6 10 6s7-2 10-6M5 13l-2 3M9.5 15.5 9 19M14.5 15.5l.5 3.5M19 13l2 3" />
									</svg>
									<svg class="eye-open d-none" width="20" height="20" viewBox="0 0 24 24" fill="none"
										stroke="currentColor" stroke-width="2" aria-hidden="true">
										<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
										<circle cx="12" cy="12" r="3" />
									</svg>
								</button>
							</div>

							<div class="d-flex justify-content-center">
								<button type="submit" data-mdb-button-init data-mdb-ripple-init
									class="btn btn-primary  btn-lg ">Connect</button>
							</div>
							<p class="text-center text-muted mt-5 mb-0">Don't have an account? <a href="{{ route('view_signup') }}"
									class="fw-bold text-body"><u>Sign up
										here</u></a></p>

						</form>

					</div>
				</div>
			</div>
		</div>
	</div>

@endsection