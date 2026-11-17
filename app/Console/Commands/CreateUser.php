<?php

namespace App\Console\Commands;

use App\Actions\Fortify\PasswordValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Creates a staff account from the command line. This is the only way to
 * create a super administrator; the web panel can only create administrators
 * and employees. Only staff roles can be created: the User role is retired.
 * The password is always prompted for, never passed as an option, so it
 * does not end up in shell history.
 *
 * Example: php artisan user:create --role=super_admin --name="Jane Doe" --email=jane@example.com
 */
#[Signature('user:create
    {--name= : Full name}
    {--email= : Email address used to sign in}
    {--role=employee : One of super_admin, admin or employee}
    {--temporary-password : Make the user choose a new password at first sign-in}')]
#[Description('Create a staff account with a given role')]
class CreateUser extends Command
{
    use PasswordValidationRules;

    public function handle(): int
    {
        $input = [
            'name' => $this->option('name') ?? text('Full name', required: true),
            'email' => Str::lower(trim($this->option('email') ?? text('Email address', required: true))),
            'role' => $this->option('role'),
            'password' => password('Password', required: true),
            'password_confirmation' => password('Confirm password', required: true),
        ];

        $validator = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'role' => ['required', Rule::enum(UserRole::class)->except(UserRole::User)],
            'password' => $this->passwordRules(),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user = new User([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);
        $user->role = UserRole::from($input['role']);
        $user->is_active = true;
        $user->password_changed_at = $this->option('temporary-password') ? null : now();
        $user->save();

        $this->components->info("Created {$user->role->label()} account for [{$user->email}].");

        return self::SUCCESS;
    }
}
