<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function showLogin() { return view('auth.login'); }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => 'required|email', 'password' => 'required']);

        if (!Auth::attempt($cred + ['is_active' => true], $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __('Identifiants incorrects ou compte désactivé.')]);
        }
        $request->session()->regenerate();
        $user = Auth::user();
        $user->forceFill(['last_login_at' => now()])->save();
        session(['locale' => $user->locale]);
        ActivityLog::record("Connexion de l'utilisateur : :name", ['name' => $user->nom_complet]);
        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function showForgot() { return view('auth.forgot'); }

    public function sendLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink($request->only('email'));
        // Réponse identique que le compte existe ou non (pas de fuite d'information).
        return back()->with('status', __('Si ce compte existe, un lien de réinitialisation vient d\'être envoyé.'));
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => 'required', 'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);
        $status = Password::reset($data, function ($user, $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60), 'must_change_password' => false])->save();
            ActivityLog::record('Mot de passe réinitialisé : :name', ['name' => $user->nom_complet], $user->id);
        });
        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __('Mot de passe modifié. Vous pouvez vous connecter.'))
            : back()->withErrors(['email' => __('Lien invalide ou expiré.')]);
    }
}
