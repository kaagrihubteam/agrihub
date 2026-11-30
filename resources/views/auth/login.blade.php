<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AgriHub | Login</title>
    <link rel="icon" type="image/png" href="{{ asset('images/agrihub/agrihub-favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/agrihub-auth.css') }}?v={{ filemtime(public_path('css/agrihub-auth.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/agrihub-reference.css') }}?v={{ filemtime(public_path('css/agrihub-reference.css')) }}">
</head>
<body class="auth-login-page">
    <div class="auth-wrapper">
        <div class="auth-shell auth-shell-login">
            <div class="auth-brand-mark" aria-hidden="true">
                <img src="{{ asset('images/agrihub/agrihub-logo.png') }}" alt="AgriHub logo">
            </div>
            <div class="auth-card">
                <h1>Welcome to AgriHub</h1>
                @if (session('logout_success'))
                    <div class="alert alert-success" role="status" aria-live="polite">{{ session('logout_success') }}</div>
                @endif
                @if (session('status'))
                    <div class="alert alert-info" role="status">{{ session('status') }}</div>
                @endif
                <form method="POST" action="{{ route('login.submit') }}">
                    @csrf
                    <div class="field">
                        <div class="input-with-icon">
                            <span aria-hidden="true">
                                <svg viewBox="0 0 24 24" focusable="false">
                                    <circle cx="12" cy="8" r="3.5"></circle>
                                    <path d="M5 21c.5-4 3-6 7-6s6.5 2 7 6"></path>
                                </svg>
                            </span>
                            <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus aria-label="Username or email" placeholder="Username or email" autocomplete="username" @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
                        </div>
                        @error('username')
                            <p id="username-error" class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="field">
                        <div class="input-with-icon">
                            <span aria-hidden="true">
                                <svg viewBox="0 0 24 24" focusable="false">
                                    <rect x="4" y="10" width="16" height="11" rx="2"></rect>
                                    <path d="M8 10V7a4 4 0 0 1 8 0v3"></path>
                                    <circle cx="12" cy="15" r="1"></circle>
                                    <path d="M12 16v2"></path>
                                </svg>
                            </span>
                            <input id="password" type="password" name="password" required aria-label="Password" placeholder="Your password" autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                            <button class="password-toggle" type="button" data-login-password-toggle="password" data-label-show="Show password" data-label-hide="Hide password" aria-label="Show password" aria-controls="password" aria-pressed="false">
                                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                    <path class="password-toggle-slash" d="m3 3 18 18"></path>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p id="password-error" class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <button class="btn btn-primary" type="submit">Login</button>
                </form>
                <a class="auth-link forgot-link" href="{{ route('password.request') }}">Forgot Password?</a>
                <p class="auth-switch">New to AgriHub? <a href="{{ route('register') }}">Sign Up Here</a></p>
            </div>
        </div>
    </div>
    <script>
        document.querySelectorAll('[data-login-password-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.loginPasswordToggle);

                if (!input) {
                    return;
                }

                const showing = input.type === 'password';
                input.type = showing ? 'text' : 'password';
                button.setAttribute('aria-pressed', String(showing));
                button.setAttribute('aria-label', showing ? button.dataset.labelHide : button.dataset.labelShow);
            });
        });
    </script>
</body>
</html>
