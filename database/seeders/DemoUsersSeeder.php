<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        if (config('demo.users_enabled') !== true) {
            return;
        }

        $admin = $this->credentials('admin');
        $customer = $this->credentials('customer');

        if ($admin['email'] === $customer['email']) {
            throw new RuntimeException('Use different email addresses for the demo admin and customer.');
        }

        DB::transaction(function () use ($admin, $customer): void {
            $this->createDemoUser('admin', 'Demo Administrator', $admin);
            $this->createDemoUser('customer', 'Demo Customer', $customer);
        });
    }

    private function credentials(string $role): array
    {
        $email = config("demo.{$role}.email");
        $password = config("demo.{$role}.password");

        $email = is_string($email) ? strtolower(trim($email)) : '';

        if (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException("Configure a valid demo {$role} email before seeding.");
        }

        if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new RuntimeException("Configure a demo {$role} password of 12–72 bytes before seeding.");
        }

        return ['email' => $email, 'password' => $password];
    }

    private function createDemoUser(string $role, string $name, array $credentials): void
    {
        $matches = User::query()->whereRaw('LOWER(email) = ?', [$credentials['email']])->get();

        if ($matches->isNotEmpty()) {
            if ($matches->count() !== 1 || $matches->first()->role !== $role) {
                throw new RuntimeException("The demo {$role} email conflicts with an existing account.");
            }

            return;
        }

        User::create([
            'name' => $name,
            'email' => $credentials['email'],
            'password' => Hash::make($credentials['password']),
            'role' => $role,
            'phone' => $role === 'customer' ? '0000000000' : null,
            'address' => $role === 'customer' ? 'Food Avenue demo address' : null,
        ]);
    }
}
