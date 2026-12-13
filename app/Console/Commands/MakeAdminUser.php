<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Prompts\Exceptions\NonInteractiveValidationException;

use function Laravel\Prompts\password;

#[Signature('cookbook:make-admin {email : The admin\'s email address} {--name= : Display name (defaults to the email address)} {--generate-password : Generate a random password instead of prompting for one}')]
#[Description('Create a cookbook admin account, or grant admin access and reset the password for an existing user')]
class MakeAdminUser extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = (string) $this->argument('email');

        if (Validator::make(['email' => $email], ['email' => ['required', 'email']])->fails()) {
            $this->error('Please provide a valid email address.');

            return self::FAILURE;
        }

        $shouldGeneratePassword = (bool) $this->option('generate-password');

        if (! $shouldGeneratePassword) {
            try {
                $password = password(
                    label: 'Password for '.$email,
                    required: true,
                    validate: fn (string $value): ?string => strlen($value) < 12 ? 'Use at least 12 characters.' : null,
                );
            } catch (NonInteractiveValidationException) {
                // No terminal to type into (e.g. --no-interaction or a non-TTY shell).
                $shouldGeneratePassword = true;
            }
        }

        if ($shouldGeneratePassword) {
            $password = Str::password(20);
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name = $this->option('name') ?: ($user->name ?? $email);
        $user->password = $password;
        $user->is_admin = true;
        $user->save();

        $this->info(($user->wasRecentlyCreated ? 'Created' : 'Updated').' admin account for '.$email.'.');

        if ($shouldGeneratePassword) {
            $this->line('Password: '.$password);
            $this->warn('Save this password now. It will not be shown again.');
        }

        return self::SUCCESS;
    }
}
