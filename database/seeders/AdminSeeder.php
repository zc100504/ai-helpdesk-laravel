<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@desapunggul.id'],
            [
                'name'     => 'Admin Desa Punggul',
                'email'    => 'admin@desapunggul.id',
                'password' => Hash::make('Admin@2026'),
                'role'     => 'admin',
                'email_verified_at' => now(),
            ]
        );
        echo "Admin user seeded.\n";
    }
}
