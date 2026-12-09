<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Recovery tool for a locked-out Owner. Run on the server by the person who
 * looks after the system, only after confirming that the Owner is who they
 * say they are.
 */
class OwnerResetPassword extends Command
{
    protected $signature = 'owner:reset-password {email : Email of the Owner account}';

    protected $description = 'Set a new password for an Owner account (recovery when the password is forgotten)';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user || ! $user->isOwner()) {
            $this->error('No Owner account found with that email.');

            return self::FAILURE;
        }

        $this->line("Resetting the password for {$user->name} ({$user->email}).");
        $this->warn('Only continue if you have confirmed this is the real Owner.');

        if (! $this->confirm('Continue?', false)) {
            $this->line('Cancelled. Nothing was changed.');

            return self::SUCCESS;
        }

        $password = $this->secret('New password');
        $confirmation = $this->secret('Type the new password again');

        $validator = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirmation],
            ['password' => ['required', 'confirmed', Password::defaults()]]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        // The model hashes the password (the 'hashed' cast).
        $user->forceFill(['password' => $password, 'is_active' => true])->save();

        // Sign the account out everywhere so an old session cannot keep access.
        $user->endOtherSessions();

        $this->info('Password updated. The Owner can now sign in with the new password.');
        $this->line('Tell them to change it again under Settings > Change Password.');

        return self::SUCCESS;
    }
}
