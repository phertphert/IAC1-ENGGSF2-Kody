<?php

namespace App\Http\Controllers\Account;

use App\Actions\Account\LoginAccount;
use App\Enums\LoginOutcome;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\GoogleLinkRequest;
use App\Http\Requests\Account\GoogleRegisterRequest;
use App\Models\User;
use App\Services\Account\GoogleAuthentication;
use App\Services\Account\GoogleOAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class GoogleAuthenticationController extends Controller
{
    public function show(Request $request, GoogleAuthentication $google, GoogleOAuth $provider): Response
    {
        return response()->view('account.google', ['identity' => $google->state($request->user()), 'available' => $provider->available()])
            ->header('Cache-Control', 'no-store, private');
    }

    public function start(Request $request, GoogleAuthentication $google): RedirectResponse
    {
        try {
            return $this->protectedRedirect($google->start($request, null, 'login'));
        } catch (Throwable) {
            return $this->failure($request);
        }
    }

    public function startRegister(Request $request, GoogleAuthentication $google): RedirectResponse
    {
        try {
            return $this->protectedRedirect($google->start($request, null, 'register'));
        } catch (Throwable) {
            return $this->protectedRedirect(redirect()->route('register')
                ->with('status', 'Google sign-up could not be started. Try again or register with your email.'));
        }
    }

    public function link(GoogleLinkRequest $request, GoogleAuthentication $google): RedirectResponse
    {
        // Validation errors stay on the management page; no OAuth query is accepted here.
        try {
            return $this->protectedRedirect($google->start($request, $request->validated()));
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            return $this->failure($request);
        }
    }

    public function callback(Request $request, GoogleAuthentication $google, GoogleOAuth $provider, LoginAccount $login): RedirectResponse
    {
        try {
            $attempt = $google->claim($request);
            $code = $request->query('code');
            if ($request->query('error') !== null || ! is_string($code) || strlen($code) > 4096 || $code === '') {
                throw new \RuntimeException('Google authorization was not completed.');
            }
            $profile = $provider->profile($request);
            $subject = $profile['subject_hash'];
            if ($attempt->intent === 'link') {
                $google->link($request, $attempt, $subject);

                return $this->signedOut($request, 'Google account linked. Sign in again to continue.', 'google-link');
            }
            if ($request->user() !== null) {
                throw new \RuntimeException('Start sign-in from a signed-out session.');
            }
            if ($attempt->intent === 'register') {
                if (DB::table('google_identities')->where('subject_hash', $subject)->exists()) {
                    return $this->protectedRedirect(redirect()->route('login')
                        ->with('status', 'This Google account is already connected to a Kody account. Sign in with Google below.'));
                }
                if (User::where('email', $profile['email'])->exists()) {
                    return $this->protectedRedirect(redirect()->route('login')
                        ->with('status', 'An account with this email already exists. Sign in with your Kody password, then open Your profile → Manage Google sign-in to connect Google.'));
                }
                if (strlen($profile['email']) > 100) {
                    return $this->protectedRedirect(redirect()->route('register')
                        ->with('status', 'This Google email address exceeds 100 characters. Register with a shorter email address.'));
                }

                $request->session()->put('google_pending_registration', [
                    'subject_hash' => $subject,
                    'email' => $profile['email'],
                    'expires_at' => now()->addMinutes(10)->timestamp,
                ]);

                return $this->protectedRedirect(redirect()->route('google.register.form'));
            }
            $outcome = $login->fromGoogle($subject, $request->session());
            if ($outcome === LoginOutcome::Authenticated) {
                return $this->protectedRedirect(
                    redirect()->route($request->user()->account_role === Role::Learner ? 'home' : 'dashboard')
                        ->with('kody_transition', 'google-login')
                );
            }
            if ($outcome === LoginOutcome::Conflict) {
                return $this->protectedRedirect(redirect()->route('login.confirmation'));
            }

            return $this->failure($request);
        } catch (Throwable) {
            return $this->failure($request);
        } finally {
            $request->session()->forget(['google_attempt_id', 'state', 'code_verifier']);
        }
    }

    public function showRegister(Request $request): Response|RedirectResponse
    {
        $pending = $this->pendingRegistration($request);
        if ($pending === null) {
            return $this->protectedRedirect(redirect()->route('register')
                ->with('status', 'Your Google sign-up session expired. Start again below.'));
        }

        return response()->view('account.google-register', [
            'googleEmail' => $pending['email'],
            'suggestedUsername' => $this->suggestUsername($pending['email']),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function completeRegister(GoogleRegisterRequest $request, GoogleAuthentication $google, LoginAccount $login): RedirectResponse
    {
        $pending = $this->pendingRegistration($request);
        if ($pending === null) {
            return $this->protectedRedirect(redirect()->route('register')
                ->with('status', 'Your Google sign-up session expired. Start again below.'));
        }

        try {
            $google->register($pending, $request->validated());
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            $request->session()->forget('google_pending_registration');

            return $this->protectedRedirect(redirect()->route('login')
                ->with('status', 'An account with this Google identity or email already exists. Sign in with your Kody password or Google.'));
        }

        $request->session()->forget('google_pending_registration');
        $outcome = $login->fromGoogle($pending['subject_hash'], $request->session());
        if ($outcome === LoginOutcome::Authenticated) {
            return $this->protectedRedirect(
                redirect()->route($request->user()->account_role === Role::Learner ? 'home' : 'dashboard')
                    ->with('kody_transition', 'google-register')
            );
        }

        return $this->protectedRedirect(redirect()->route('login')
            ->with('status', 'Your Kody account is ready. Sign in with Google or your Kody password.'));
    }

    public function unlink(GoogleLinkRequest $request, GoogleAuthentication $google): RedirectResponse
    {
        $google->unlink($request, $request->validated());

        return $this->signedOut($request, 'Google account unlinked. Use your Kody password to sign in.');
    }

    /**
     * @return ?array{subject_hash: string, email: string}
     */
    private function pendingRegistration(Request $request): ?array
    {
        $pending = $request->session()->get('google_pending_registration');
        if (! is_array($pending)
            || ! is_string($pending['subject_hash'] ?? null)
            || ! preg_match('/\A[a-f0-9]{64}\z/', $pending['subject_hash'])
            || ! is_string($pending['email'] ?? null)
            || ! is_int($pending['expires_at'] ?? null)
            || now()->timestamp >= $pending['expires_at']) {
            $request->session()->forget('google_pending_registration');

            return null;
        }

        return [
            'subject_hash' => $pending['subject_hash'],
            'email' => $pending['email'],
        ];
    }

    private function suggestUsername(string $email): string
    {
        $local = explode('@', $email, 2)[0];
        $cleaned = preg_replace('/[^A-Za-z0-9_.-]/', '', $local) ?? '';
        $candidate = substr($cleaned, 0, 30);
        if (strlen($candidate) < 6 || User::where('username', $candidate)->exists()) {
            return '';
        }

        return $candidate;
    }

    private function signedOut(Request $request, string $message, ?string $transition = 'logout'): RedirectResponse
    {
        Auth::guard()->forgetUser();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $redirect = redirect()->route('login')->with('status', $message);
        if ($transition !== null) {
            $redirect->with('kody_transition', $transition);
        }

        return $this->protectedRedirect($redirect);
    }

    private function failure(Request $request): RedirectResponse
    {
        $request->session()->forget(['google_attempt_id', 'state', 'code_verifier']);

        return $this->protectedRedirect(redirect()->route($request->user() === null ? 'login' : 'account.google')
            ->with('status', 'Google sign-in could not be completed. Start again or use your Kody password.'));
    }

    private function protectedRedirect(RedirectResponse $response): RedirectResponse
    {
        return $response->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
    }
}
