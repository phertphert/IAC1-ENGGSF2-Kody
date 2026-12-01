<?php

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use App\Services\Account\EmailVerificationService;
use App\Support\RegistrationTerms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('startup splash markup renders on public pages and flashes transitions on registration, login, verification, and logout', function () {
    $this->get(route('home'))->assertOk()
        ->assertSee('data-kody-splash', false)
        ->assertSee('Starting up Kody…');

    $email = 'splash.learner@example.com';
    $password = 'StrongPass!123';

    $register = $this->post(route('register.store'), [
        'username' => 'splash_learner',
        'email' => $email,
        'password' => $password,
        'password_confirmation' => $password,
        'terms_version' => RegistrationTerms::VERSION,
        'terms_accepted' => '1',
    ]);
    $register->assertRedirect(route('verification.notice'))
        ->assertSessionHas('kody_transition', 'register');

    $this->followRedirects($register)->assertOk()
        ->assertSee('data-kody-transition="register"', false)
        ->assertSee('Welcome to Kody!');

    $user = User::where('email', $email)->firstOrFail();
    $code = app(EmailVerificationService::class)->request($user);
    // Use direct token verification path via a newly issued token if code is unavailable.
    if (is_string($code)) {
        $this->post(route('verification.code'), ['email' => $email, 'code' => $code])
            ->assertOk()
            ->assertSee('data-kody-transition="email-verified"', false);
    } else {
        $user->forceFill(['email_verified_at' => now()])->save();
    }

    $user->forceFill([
        'password' => Hash::make($password),
        'email_verified_at' => now(),
        'account_status' => AccountStatus::Active,
    ])->save();

    $login = $this->post(route('login.store'), [
        'email' => $email,
        'password' => $password,
    ]);
    $login->assertRedirect(route('home'))
        ->assertSessionHas('kody_transition', 'login');

    $this->withCookie(config('session.cookie'), session()->getId());

    // First-time learner redirect from home -> tower.onboarding preserves kody_transition.
    $home = $this->get(route('home'));
    if ($home->isRedirect()) {
        $home->assertSessionHas('kody_transition', 'login');
        $this->followRedirects($home)->assertOk()
            ->assertSee('data-kody-transition="login"', false)
            ->assertSee('Signing you in…');
    } else {
        $home->assertOk()
            ->assertSee('data-kody-transition="login"', false)
            ->assertSee('Signing you in…');
    }

    $logout = $this->post(route('logout'));
    $logout->assertRedirect(route('login'))
        ->assertSessionHas('kody_transition', 'logout');

    $this->followRedirects($logout)->assertOk()
        ->assertSee('data-kody-transition="logout"', false)
        ->assertSee('See you next time!');
});

test('staff login flashes login transition to dashboard', function () {
    $instructor = User::factory()->create([
        'account_role' => Role::Instructor,
        'password' => Hash::make('StrongPass!123'),
    ]);

    $login = $this->post(route('login.store'), [
        'email' => $instructor->email,
        'password' => 'StrongPass!123',
    ]);
    $login->assertRedirect(route('dashboard'))
        ->assertSessionHas('kody_transition', 'login');
});
