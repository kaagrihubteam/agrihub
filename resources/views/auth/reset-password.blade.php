<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password | AgriHub</title>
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
                <h1>Reset Password</h1>
                @if ($errors->any())
                    <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
                @endif
                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <input type="hidden" name="email" value="{{ old('email', $email) }}">
                    <div class="field">
                        <label for="password">New Password</label>
                        <input id="password" type="password" name="password" minlength="8" required autocomplete="new-password" autofocus>
                    </div>
                    <div class="field">
                        <label for="password_confirmation">Confirm New Password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
                    </div>
                    <button class="btn btn-primary" type="submit">Update Password</button>
                </form>
                <p class="auth-switch"><a href="{{ route('login') }}">Back to Login</a></p>
            </main>
        </div>
    </div>
</body>
</html>
