<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AgriHub | Sign Up</title>
    <link rel="icon" type="image/png" href="{{ asset('images/agrihub/agrihub-favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/agrihub-auth.css') }}?v={{ filemtime(public_path('css/agrihub-auth.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/agrihub-reference.css') }}?v={{ filemtime(public_path('css/agrihub-reference.css')) }}">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-shell auth-shell-register">
            <div class="auth-brand-mark" aria-hidden="true">
                <img src="{{ asset('images/agrihub/agrihub-logo.png') }}" alt="AgriHub logo">
            </div>
            <div class="auth-card">
                <h1>Create Your AgriHub Account</h1>
                @if ($errors->any())
                    <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
                @endif
                <form method="POST" action="{{ route('register.submit') }}">
                    @csrf
                    <div class="field">
                        <label for="name">Full Name</label>
                        <div class="input-with-icon">
                            <span aria-hidden="true">♙</span>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="Your full name">
                        </div>
                    </div>
                    <div class="field">
                        <label for="username">Username</label>
                        <div class="input-with-icon">
                            <span aria-hidden="true">◉</span>
                            <input id="username" name="username" type="text" value="{{ old('username') }}" required autocomplete="username" placeholder="Choose a username">
                        </div>
                    </div>
                    <div class="field">
                        <label for="email">Email Address</label>
                        <div class="input-with-icon">
                            <span aria-hidden="true">@</span>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="you@example.com">
                        </div>
                    </div>
                    <div class="field">
                        <label for="address">Address / Location <span>(optional)</span></label>
                        <div class="input-with-icon">
                            <span aria-hidden="true">⌖</span>
                            <input id="address" name="address" type="text" value="{{ old('address') }}" maxlength="255" autocomplete="street-address" placeholder="Your farm or service location">
                        </div>
                    </div>
                    <div class="field">
                        <label for="role">Account Type</label>
                        <div class="input-with-icon">
                            <span aria-hidden="true">♙</span>
                            <select id="role" name="role" required>
                                <option value="" disabled @selected(old('role') === null)>Choose your account type</option>
                                <option value="user" @selected(old('role') === 'user')>Customer / Farmer</option>
                                <option value="provider" @selected(old('role') === 'provider')>Provider</option>
                            </select>
                        </div>
                    </div>
                    <div class="field">
                        <label for="password">Create Password</label>
                        <div class="input-with-icon">
                            <span aria-hidden="true">▣</span>
                            <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password" placeholder="At least 8 characters">
                            <button class="password-toggle" type="button" data-register-password-toggle="password" data-label-show="Show create password" data-label-hide="Hide create password" aria-label="Show create password" aria-controls="password" aria-pressed="false">
                                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                    <path class="password-toggle-slash" d="m3 3 18 18"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div class="field">
                        <label for="password_confirmation">Confirm Password</label>
                        <div class="input-with-icon">
                            <span aria-hidden="true">▣</span>
                            <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password" placeholder="Repeat your password">
                            <button class="password-toggle" type="button" data-register-password-toggle="password_confirmation" data-label-show="Show confirm password" data-label-hide="Hide confirm password" aria-label="Show confirm password" aria-controls="password_confirmation" aria-pressed="false">
                                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                    <path class="password-toggle-slash" d="m3 3 18 18"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <button class="btn btn-primary" type="submit">Sign Up</button>
                </form>
                <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Sign In Here</a></p>
            </div>
        </div>
    </div>
    <script>
        document.querySelectorAll('[data-register-password-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.registerPasswordToggle);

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
