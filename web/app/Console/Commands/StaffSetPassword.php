<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

/**
 * Set or reset a staff password from the server terminal. The password is typed at a hidden prompt, never
 * passed as an argument, so it stays out of shell history. Creates a super_admin when the e-mail is new.
 */
class StaffSetPassword extends Command
{
    protected $signature = 'staff:set-password {email : Staff e-mail address} {--role= : Role to give (default super_admin for a new account)} {--clear-2fa : Remove the authenticator app so 2FA is set up again at next login} {--password-file= : Read the password from this file instead of the prompt (for cron, where there is no terminal). The file is deleted after it is read}';

    protected $description = 'Set or reset a staff password (hidden prompt). Creates a super_admin account if the e-mail does not exist';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        if (Validator::make(['email' => $email], ['email' => ['required', 'email']])->fails()) {
            $this->error('That is not a valid e-mail address.');

            return self::FAILURE;
        }

        $role = $this->option('role');
        if ($role !== null && ! in_array($role, User::STAFF_ROLES, true)) {
            $this->error('Role must be one of: '.implode(', ', User::STAFF_ROLES));

            return self::FAILURE;
        }

        $user = User::withTrashed()->where('email', $email)->first();
        $creating = $user === null;
        if (! $creating && ! $user->hasAnyRole(User::STAFF_ROLES) && $role === null) {
            $this->error('That account is a member, not staff. Add --role=super_admin (or another staff role) if you really want to make it staff.');

            return self::FAILURE;
        }

        $file = $this->option('password-file');
        if ($file !== null) {
            $path = realpath((string) $file);
            if ($path === false || ! is_file($path)) {
                $this->error('Password file not found.');

                return self::FAILURE;
            }
            foreach ([base_path('public'), dirname(base_path()).'/public_html'] as $dir) {
                $web = realpath($dir);
                if ($web !== false && str_starts_with($path, $web.DIRECTORY_SEPARATOR)) {
                    @unlink($path);
                    $this->error('The password file was inside a web folder, so it was deleted unread. Put it outside public_html and public, for example in your home folder.');

                    return self::FAILURE;
                }
            }
            $password = rtrim((string) file_get_contents($path), "\r\n");
            @unlink($path); // single use, whatever happens next
            $this->line('Password file read and deleted.');
        } else {
            $password = (string) $this->secret('New password (typing is hidden)');
        }
        $check = Validator::make(['password' => $password], ['password' => ['required', Password::defaults()]]);
        if ($check->fails()) {
            $this->error($check->errors()->first('password'));

            return self::FAILURE;
        }
        if ($file === null && $password !== (string) $this->secret('Type it again')) {
            $this->error('The two entries do not match. Nothing was changed.');

            return self::FAILURE;
        }

        $user ??= new User(['name' => 'Administrator', 'email' => $email]);
        $user->password = $password; // hashed by the model cast
        $user->forceFill([
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => $user->email_verified_at ?? now(),
            'failed_login_count' => 0,
            'locked_until' => null,
            'must_reset_password' => false,
            'deleted_at' => null,
        ]);
        if ($this->option('clear-2fa')) {
            $user->forceFill(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null]);
        }
        $user->save();

        $grant = $role ?? ($creating ? 'super_admin' : null);
        if ($grant) {
            Role::findOrCreate($grant, 'web');
            $user->syncRoles([$grant]);
        }

        AuditLog::record($creating ? 'staff.created_cli' : 'staff.password_reset_cli', $user, ['password']);
        $this->info(($creating ? 'Created' : 'Updated').": {$email} (roles: ".$user->getRoleNames()->implode(', ').'). Sign in at /admin/login.');
        if (! $this->option('clear-2fa')) {
            $this->line('If you also lost the authenticator app, run again with --clear-2fa.');
        }

        return self::SUCCESS;
    }
}
