@extends('Guest.layouts.app')

@section('title', 'Reset Password')

@section('content')
    <section class="ah-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6 col-xl-5">
                    <div class="card p-4">
                        <h1 class="h3 mb-2">Buat password baru</h1>

                        @if ($errors->any())
                            <div class="alert alert-danger">{{ $errors->first() }}</div>
                        @endif

                        <form method="POST" action="{{ route('password.store') }}">
                            @csrf
                            <input name="token" type="hidden" value="{{ $token }}">
                            <div class="mb-3">
                                <label class="form-label" for="email">Email</label>
                                <input class="form-control" id="email" name="email" type="email"
                                    value="{{ old('email', $email) }}" autocomplete="email" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="password">Password baru</label>
                                <input class="form-control" id="password" name="password" type="password"
                                    minlength="8" autocomplete="new-password" required autofocus>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="password_confirmation">Konfirmasi password baru</label>
                                <input class="form-control" id="password_confirmation" name="password_confirmation"
                                    type="password" minlength="8" autocomplete="new-password" required>
                            </div>
                            <button class="btn btn-ah" type="submit">Simpan password baru</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
