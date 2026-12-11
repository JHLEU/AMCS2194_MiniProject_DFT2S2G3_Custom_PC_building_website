<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ErpAuthController extends Controller
{
    /** Used to equalize timing when the account is missing or not staff. */
    private const DUMMY_PASSWORD_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isStaff()) {
            return redirect()->route('erp.dashboard');
        }

        return view('erp.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $field = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::with('role')->where($field, $credentials['login'])->first();

        if (! $user || ! $user->isStaff()) {
            Hash::check($credentials['password'], self::DUMMY_PASSWORD_HASH);

            return $this->failedLogin();
        }

        // Drop any lingering customer session before signing staff in.
        if (Auth::check() && ! Auth::user()->isStaff()) {
            Auth::logout();
        }

        // Staff sessions never get remember-me cookies.
        if (! Auth::attempt([$field => $credentials['login'], 'password' => $credentials['password']], false)) {
            return $this->failedLogin();
        }

        $request->session()->regenerate();

        // Only honour intended URLs inside the ERP (ignore stale storefront ones like /cart).
        $intended = $request->session()->pull('url.intended');
        if (is_string($intended)) {
            $path = '/'.ltrim((string) parse_url($intended, PHP_URL_PATH), '/');
            if ($path === '/erp' || str_starts_with($path, '/erp/')) {
                return redirect()->to($intended);
            }
        }

        return redirect()->route('erp.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function failedLogin(): RedirectResponse
    {
        return back()
            ->withErrors(['login' => 'Invalid staff credentials.'])
            ->onlyInput('login');
    }
}
