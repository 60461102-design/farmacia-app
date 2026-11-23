@extends('layouts.admin')

@section('title', __('Iniciar sesión'))

@section('content')
    <div class="row h-100">
        <div class="col-lg-5 col-12">
            <div id="auth-left">
                <div class="auth-logo">
                    <a href="{{ url('/') }}">
                        <img src="{{ asset('assets/compiled/svg/logo.svg') }}" alt="{{ config('app.name', 'Farmacia') }}">
                    </a>
                </div>

                <h1 class="auth-title">{{ __('Iniciar sesión') }}</h1>
                <p class="auth-subtitle mb-5">{{ __('Ingresa con los datos de tu cuenta.') }}</p>

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="form-group position-relative has-icon-left mb-4">
                        <input
                            id="email"
                            type="email"
                            class="form-control form-control-xl @error('email') is-invalid @enderror"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="{{ __('Correo electrónico') }}"
                            required
                            autocomplete="email"
                            autofocus
                            @error('email') aria-describedby="email-error" @enderror>
                        <div class="form-control-icon">
                            <i class="bi bi-person" aria-hidden="true"></i>
                        </div>
                        @error('email')
                            <div id="email-error" class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </div>
                        @enderror
                    </div>

                    <div class="form-group position-relative has-icon-left mb-4">
                        <input
                            id="password"
                            type="password"
                            class="form-control form-control-xl @error('password') is-invalid @enderror"
                            name="password"
                            placeholder="{{ __('Contraseña') }}"
                            required
                            autocomplete="current-password"
                            @error('password') aria-describedby="password-error" @enderror>
                        <div class="form-control-icon">
                            <i class="bi bi-shield-lock" aria-hidden="true"></i>
                        </div>
                        @error('password')
                            <div id="password-error" class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </div>
                        @enderror
                    </div>

                    <div class="form-check form-check-lg d-flex align-items-end">
                        <input
                            class="form-check-input me-2"
                            type="checkbox"
                            name="remember"
                            id="remember"
                            {{ old('remember') ? 'checked' : '' }}>
                        <label class="form-check-label text-gray-600" for="remember">
                            {{ __('Mantener sesión iniciada') }}
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg shadow-lg mt-5">
                        {{ __('Iniciar sesión') }}
                    </button>
                </form>

                <div class="text-center mt-5 text-lg fs-4">
                    @if (Route::has('register'))
                        <p class="text-gray-600">
                            {{ __('¿No tienes una cuenta?') }}
                            <a href="{{ route('register') }}" class="font-bold">{{ __('Regístrate') }}</a>.
                        </p>
                    @endif

                    @if (Route::has('password.request'))
                        <p>
                            <a class="font-bold" href="{{ route('password.request') }}">
                                {{ __('¿Olvidaste tu contraseña?') }}
                            </a>
                        </p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-7 d-none d-lg-block">
            <div
                id="auth-right"
                style="background-image: url('{{ asset('assets/compiled/png/4853433.png') }}'), linear-gradient(90deg, #2d499d, #3f5491);">
            </div>
        </div>
    </div>
@endsection
