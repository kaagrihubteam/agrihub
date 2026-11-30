<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot Password | AgriHub</title>
    <link rel="icon" type="image/png" href="{{ asset('images/agrihub/agrihub-favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/agrihub-auth.css') }}">
    <link rel="stylesheet" href="{{ asset('css/agrihub-reference.css') }}?v={{ filemtime(public_path('css/agrihub-reference.css')) }}">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-shell auth-shell-login">
            <div class="auth-brand-mark" aria-hidden="true">
                <img src="{{ asset('images/agrihub/agrihub-logo.png') }}" alt="AgriHub logo">
            </div>
            <main class="auth-card">
                <h1>Forgot Password?</h1>
                <p class="sub">Enter the email address linked to your account and we’ll send you a reset link.</p>
                @if (session('status'))
                    <div class="alert alert-info" role="status">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
                @endif
                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <div class="field">
                        <label for="email">Email Address</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>
                    </div>
                    <button class="btn btn-primary" type="submit">Send Reset Link</button>
                </form>
                <p class="auth-switch"><a href="{{ route('login') }}">Back to Login</a></p>
            </main>
        </div>
    </div>
</body>
</html>
