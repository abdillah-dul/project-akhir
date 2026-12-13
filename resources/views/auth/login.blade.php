@extends('Guest.layouts.app')

@section('title', 'Login')

@section('content')
    <section class="ah-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6 col-xl-5">
                    <div class="card p-4">
                        <h1 class="h3 mb-2">Login DulAuto</h1>
                        <p class="mb-4">Masuk menggunakan akun Admin atau Pelanggan.</p>

                        @if (session('status'))
                            <div class="alert alert-success">{{ session('status') }}</div>
                        @endif
                        @if ($errors->any())
                            <div class="alert alert-danger">{{ $errors->first() }}</div>
                        @endif

                        <form method="POST" action="{{ route('login.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="email">Email</label>
                                <input class="form-control" id="email" name="email" type="email"
                                    value="{{ old('email') }}" autocomplete="email" required autofocus>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="password">Password</label>
                                <input class="form-control" id="password" name="password" type="password"
                                    autocomplete="current-password" required>
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" id="remember" name="remember" type="checkbox" value="1">
                                <label class="form-check-label" for="remember">Ingat saya</label>
                            </div>
                            <button class="btn btn-ah" type="submit">Login</button>
                        </form>

                        <div class="my-3 text-center">atau</div>
                        <a class="btn btn-outline-secondary w-100" href="{{ route('login.google') }}">
                            Login with Google
                        </a>

                        <p class="mt-4 mb-1"><a href="{{ route('password.request') }}">Lupa password?</a></p>
                        <p class="mb-0">Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai Pelanggan</a></p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
