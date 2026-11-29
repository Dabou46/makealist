<?php

namespace App\Http\Controllers;

use App\Domain\MagicLink;
use App\Mail\LoginLinkMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Connexion par lien magique et inscription (legacy/app/handlers/auth.php). Pas de mot de passe.
 * La réponse est la même que l'adresse soit connue ou non : on ne révèle pas qui a un compte.
 */
class AuthController extends Controller
{
    public function __construct(private MagicLink $links) {}

    public function showLogin()
    {
        return Auth::check() ? redirect('/') : view('auth.login');
    }

    public function sendLink(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']], [
            'email.*' => 'Indique une adresse e-mail valable.',
        ]);
        $this->throttle($request);
        $user = User::where('email', mb_strtolower($data['email']))->first();
        $link = $user ? $this->links->create($user, redirectTo: session('url.intended') ? parse_url(session('url.intended'), PHP_URL_PATH) : null) : null;
        if ($user && $link) {
            Mail::to($user->email)->queue(new LoginLinkMail($user, $link));
        }

        return view('auth.sent', ['devLink' => app()->isLocal() ? $link : null, 'email' => $data['email']]);
    }

    public function showRegister()
    {
        return Auth::check() ? redirect('/') : view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:190'],
            'terms' => ['accepted'],
        ], [
            'name.*' => 'Indique ton prénom.',
            'email.*' => 'Indique une adresse e-mail valable.',
            'terms.*' => "Merci d'accepter les conditions d'utilisation.",
        ]);
        $this->throttle($request);
        $email = mb_strtolower($data['email']);
        // Adresse déjà inscrite : on envoie simplement un lien de connexion, sans le dire à l'écran.
        $user = User::firstOrCreate(['email' => $email], ['name' => trim($data['name'])]);
        if ($link = $this->links->create($user)) {
            Mail::to($user->email)->queue(new LoginLinkMail($user, $link));
        }

        return view('auth.sent', ['devLink' => app()->isLocal() ? $link : null, 'email' => $email]);
    }

    /** Le lien ne connecte pas directement : les antivirus de messagerie le visitent et le consommeraient. */
    public function showLink(Request $request)
    {
        $token = $request->query('t');
        $valid = (bool) $this->links->find($token);

        return response()->view('auth.link', ['token' => $valid ? $token : null], $valid ? 200 : 410);
    }

    public function login(Request $request)
    {
        $result = $this->links->consume($request->input('t'));
        if (! $result) {
            return response()->view('auth.link', ['token' => null], 410);
        }
        [$user, $redirect] = $result;
        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now(), 'email_verified_at' => $user->email_verified_at ?? now()])->save();

        return redirect()->intended($redirect ?? '/');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /** Protection contre les abus : 10 demandes par heure et par adresse IP. */
    private function throttle(Request $request): void
    {
        $key = 'login-link:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            abort(429, 'Trop de demandes. Réessaie dans un moment.');
        }
        RateLimiter::hit($key, 3600);
    }
}
