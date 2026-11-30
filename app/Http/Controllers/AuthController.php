<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function loginPage(): View
    {
        return view('auth.login');
    }

    public function registerPage(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => mb_strtolower(trim($email))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash:ascii', 'min:3', 'max:30', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'address' => ['nullable', 'string', 'max:255'],
            'role' => ['required', 'string', 'in:user,provider'],
        ]);

        $address = isset($validated['address']) ? trim($validated['address']) : null;
        $address = $address === '' ? null : $address;
        $user = DB::transaction(static function () use ($validated, $address): User {
            if ($address !== null) {
                Location::query()->firstOrCreate(['name' => $address]);
            }

            return User::create([
                'name' => $validated['name'],
                'username' => mb_strtolower($validated['username']),
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'address' => $address,
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        $dashboardRoute = $user->role === 'provider' ? 'provider.dashboard' : 'user.dashboard';

        return redirect()->intended(route($dashboardRoute));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'This field is required.',
            'password.required' => 'This field is required.',
        ]);

        $identifier = mb_strtolower(trim($credentials['username']));
        $user = User::query()
            ->where('username', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if ($user !== null && Auth::attempt([
            'email' => $user->email,
            'password' => $credentials['password'],
        ], $request->boolean('remember'))) {
            $request->session()->regenerate();

            $dashboardRoute = match ($user->role) {
                'provider' => 'provider.dashboard',
                'admin' => 'admin.dashboard',
                default => 'user.dashboard',
            };

            $intendedUrl = $request->session()->get('url.intended');

            if (is_string($intendedUrl)) {
                $intendedPath = parse_url($intendedUrl, PHP_URL_PATH);
                $dashboardPaths = [
                    parse_url(route('user.dashboard'), PHP_URL_PATH) => 'user',
                    parse_url(route('provider.dashboard'), PHP_URL_PATH) => 'provider',
                    parse_url(route('admin.dashboard'), PHP_URL_PATH) => 'admin',
                ];

                if (is_string($intendedPath)
                    && isset($dashboardPaths[$intendedPath])
                    && $dashboardPaths[$intendedPath] !== $user->role) {
                    $request->session()->forget('url.intended');
                }
            }

            return redirect()->intended(route($dashboardRoute));
        }

        return back()
            ->withErrors(['username' => 'These credentials do not match our records.'])
            ->onlyInput('username');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $response = redirect()->route('login');

        if ($request->routeIs('logout.browse')) {
            return $response;
        }

        return $response->with('logout_success', 'You have successfully logged out.');
    }
}
