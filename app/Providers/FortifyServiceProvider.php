<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Responses\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Give the same answer whether or not the email has an account.
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class,
            fn () => new SuccessfulPasswordResetLinkRequestResponse(Password::RESET_LINK_SENT));

        $this->app->singleton(LoginResponse::class, fn () => new class implements LoginResponse
        {
            /** Return to the page first asked for, but only inside the user's own area. */
            public function toResponse($request)
            {
                $area = $request->user()->is_super_admin ? '/admin/' : '/app/';
                $intended = (string) $request->session()->pull('url.intended');

                return redirect()->to(str_starts_with((string) parse_url($intended, PHP_URL_PATH), $area) ? $intended : '/home');
            }
        });
    }

    public function boot(): void
    {
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::loginView(fn () => view('auth.login'));
        // No page asks for password confirmation, so this route just goes home.
        Fortify::confirmPasswordView(fn () => redirect('/home'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));

        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', $request->string('email')->lower()->toString())->first();
            if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
                return null;
            }
            if (! $user->is_super_admin && ! $user->currentCompany()?->isActive()) {
                throw ValidationException::withMessages(['email' => 'This company account is suspended. Please contact the administrator.']);
            }

            return $user;
        });

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request)));
    }
}
