<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        // The password is random: set your own with "Forgot password" or tinker.
        foreach (config('admin.emails') as $email) {
            User::firstOrCreate(
                ['email' => $email],
                ['name' => 'Admin User', 'password' => Hash::make(Str::random(40))],
            );
        }
    }
}
