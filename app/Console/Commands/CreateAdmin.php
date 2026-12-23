<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Create an admin, or turn an existing user into one with a new password';

    public function handle(): int
    {
        $data = [
            'name' => text('Name', required: true),
            'email' => strtolower(text('Email', required: true)),
            'password' => password('Password (min. 10 characters)', required: true),
        ];

        $validator = Validator::make($data, ['email' => 'email', 'password' => 'min:10']);

        if ($validator->fails()) {
            $this->components->error($validator->errors()->first());

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $data['email']]);
        $user->fill($data);
        $user->forceFill(['is_admin' => true, 'email_verified_at' => now()])->save();

        $this->components->info("Admin {$user->email} is ready.");

        return self::SUCCESS;
    }
}
