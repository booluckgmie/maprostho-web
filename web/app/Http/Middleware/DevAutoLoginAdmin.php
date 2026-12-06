<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * LOCAL DEVELOPMENT ONLY. Signs the seeded demo super admin into the admin panel so you can
 * work without the login + authenticator step.
 *
 * Safety: does nothing unless BOTH the app environment is exactly "local" AND ADMIN_DEV_BYPASS=true.
 * It never creates accounts (the demo seeder owns that) and only ever uses the fixed demo address.
 * The environment is checked here as well as in the panel provider on purpose.
 */
class DevAutoLoginAdmin
{
    public const DEMO_EMAIL = 'super_admin@demo.test';

    public static function enabled(): bool
    {
        return app()->environment('local') && config('app.admin_dev_bypass') === true;
    }

    public function handle(Request $request, Closure $next)
    {
        if (self::enabled() && ! Auth::guard('web')->check()) {
            $user = User::where('email', self::DEMO_EMAIL)->first();
            if ($user) {
                Auth::guard('web')->login($user);
                Log::warning('admin.dev_bypass_login', ['user_id' => $user->id]);
            }
        }

        return $next($request);
    }
}
