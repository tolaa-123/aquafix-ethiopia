<?php

namespace App\\Console\\Commands;

use App\\Models\\User;
use Illuminate\\Console\\Command;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Validator;

class CreateAdministrator extends Command
{
    protected $signature = 'aqua:make-admin {name} {email}';
    protected $description = 'Create the first AquaFix administrator from a trusted server console.';

    public function handle(): int
    {
        $name = trim((string) $this->argument('name'));
        $email = strtolower(trim((string) $this->argument('email')));

        $validator = Validator::make(
            ['name' => $name, 'email' => $email],
            ['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:190']]
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first());
            return self::FAILURE;
        }

        $password = $this->secret('Choose a strong administrator password (minimum 12 characters)');
        $confirmation = $this->secret('Confirm the administrator password');

        if (
            !is_string($password) ||
            strlen($password) < 12 ||
            !preg_match('/[A-Za-z]/', $password) ||
            !preg_match('/[0-9]/', $password) ||
            !is_string($confirmation) ||
            !hash_equals($password, $confirmation)
        ) {
            $this->error('Passwords must match, be at least 12 characters, and contain letters and numbers.');
            return self::FAILURE;
        }

        try {
            $user = DB::transaction(function () use ($name, $email, $password) {
                // PostgreSQL table lock serializes concurrent first-admin attempts.
                DB::statement('LOCK TABLE users IN EXCLUSIVE MODE');

                if (User::query()->where('role', 'administrator')->exists()) {
                    throw new \\RuntimeException('An administrator account already exists. Use the existing administrator to invite or promote users.');
                }

                if (User::query()->where('email', $email)->orWhere('phone', $email)->exists()) {
                    throw new \\RuntimeException('An account already uses this email or identifier. Choose a different administrator email.');
                }

                return User::create([
                    'name' => $name,
                    'email' => $email,
                    'phone' => null,
                    'password' => $password,
                    'role' => 'administrator',
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'must_set_password' => false,
                ]);
            });
        } catch (\\Throwable $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }

        $this->newLine();
        $this->info('First administrator created successfully.');
        $this->line('Account: '.$user->email);
        $this->line('Sign in at your AquaFix website login page.');
        $this->warn('Keep this account secure. Do not share its password or use it for everyday testing.');
        return self::SUCCESS;
    }
}
