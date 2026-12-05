<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Validation\Rules\Password::defaults(fn () => app()->environment('production')
            ? \Illuminate\Validation\Rules\Password::min(12)->mixedCase()->numbers()->uncompromised()
            : \Illuminate\Validation\Rules\Password::min(12));

        // One central authorisation rule for the admin resources. Filament asks the Gate
        // (viewAny/view/create/update/delete/...) for each model; we answer from role permissions.
        // Anything not listed here falls through to normal Laravel authorisation.
        $areas = [
            \App\Models\User::class => 'members',
            \App\Models\MemberProfile::class => 'members',
            \App\Models\Payment::class => 'payments',
            \App\Models\PaymentReceipt::class => 'payments',
            \App\Models\Registration::class => 'registrations',
            \App\Models\Conference::class => 'conferences',
            \App\Models\FeeCategory::class => 'conferences',
            \App\Models\Post::class => 'content',
            \App\Models\Event::class => 'content',
        ];

        \Illuminate\Support\Facades\Gate::before(function ($user, string $ability, array $arguments) use ($areas) {
            $subject = $arguments[0] ?? null;
            $class = is_object($subject) ? $subject::class : $subject;

            if (! is_string($class) || ! isset($areas[$class])) {
                return null;
            }

            if ($user->hasRole('super_admin')) {
                return true;
            }

            $read = ['viewAny', 'view'];

            // Privilege-escalation guard: only a super_admin may modify, delete or restore staff accounts
            // (anyone holding a staff role), even if they hold members.manage.
            if ($subject instanceof \App\Models\User
                && ! in_array($ability, $read, true)
                && $ability !== 'create'
                && $subject->hasAnyRole(\App\Models\User::STAFF_ROLES)) {
                return false;
            }

            return $user->can($areas[$class].(in_array($ability, $read, true) ? '.view' : '.manage'));
        });
    }
}
