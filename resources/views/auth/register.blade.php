@extends('Guest.layouts.app')

@section('title', 'Registrasi Pelanggan')

@section('content')
    <section class="ah-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6 col-xl-5">
                    <div class="card p-4">
                        <h1 class="h3 mb-2">Registrasi Pelanggan</h1>
                        <p class="mb-4">Buat akun DulAuto sebagai Pelanggan.</p>

                        @if ($errors->any())
                            <div class="alert alert-danger">{{ $errors->first() }}</div>
                        @endif

                        <form method="POST" action="{{ route('register.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="name">Nama</label>
                                <input class="form-control" id="name" name="name" type="text"
                                    value="{{ old('name') }}" maxlength="255" autocomplete="name" required autofocus>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="email">Email</label>
                                <input class="form-control" id="email" name="email" type="email"
                                    value="{{ old('email') }}" maxlength="255" autocomplete="email" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="password">Password</label>
                                <input class="form-control" id="password" name="password" type="password"
                                    minlength="8" autocomplete="new-password" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="password_confirmation">Konfirmasi password</label>
                                <input class="form-control" id="password_confirmation" name="password_confirmation"
                                    type="password" minlength="8" autocomplete="new-password" required>
                            </div>
                            <button class="btn btn-ah" type="submit">Daftar sebagai Pelanggan</button>
                        </form>

                        <p class="mt-4 mb-0">Sudah punya akun? <a href="{{ route('login') }}">Login</a></p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
