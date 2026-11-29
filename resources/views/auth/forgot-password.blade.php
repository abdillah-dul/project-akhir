@extends('Guest.layouts.app')

@section('title', 'Lupa Password')

@section('content')
    <section class="ah-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6 col-xl-5">
                    <div class="card p-4">
                        <h1 class="h3 mb-2">Lupa password</h1>
                        <p class="mb-4">Masukkan email akun untuk menerima tautan reset password.</p>

                        @if (session('status'))
                            <div class="alert alert-success">{{ session('status') }}</div>
                        @endif
                        @if ($errors->any())
                            <div class="alert alert-danger">{{ $errors->first() }}</div>
                        @endif

                        <form method="POST" action="{{ route('password.email') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="email">Email</label>
                                <input class="form-control" id="email" name="email" type="email"
                                    value="{{ old('email') }}" autocomplete="email" required autofocus>
                            </div>
                            <button class="btn btn-ah" type="submit">Kirim tautan reset</button>
                        </form>
                        <p class="mt-4 mb-0"><a href="{{ route('login') }}">Kembali ke login</a></p>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
