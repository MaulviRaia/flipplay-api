<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class CreatorUserSeeder extends Seeder
{
    public function run(): void
    {
        $creator = User::firstOrNew(['email' => 'admin@flipplay.test']);

        $creator->name = 'FlipPlay Creator';
        // Akun creator dibuat melalui seeder, bukan melalui request register.
        $creator->role = 'creator';
        $creator->password = 'admin123';
        $creator->save();

        $this->command?->info('Creator login: admin@flipplay.test / admin123');
    }
}
