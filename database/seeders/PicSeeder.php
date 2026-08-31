<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class PicSeeder extends Seeder
{
    public function run(): void
    {
        $staff = [
            [
                'name'       => 'I Wayan Sudiana',
                'phone'      => '081234560001',
                'email'      => 'kasi.pelayanan@desapunggul.id',
                'department' => 'Kasi Pelayanan',
                'role'       => 'pic',
                'password'   => Hash::make('Staff@2026'),
            ],
            [
                'name'       => 'Ni Nyoman Ayu',
                'phone'      => '081234560002',
                'email'      => 'kasi.pemerintahan@desapunggul.id',
                'department' => 'Kasi Pemerintahan',
                'role'       => 'pic',
                'password'   => Hash::make('Staff@2026'),
            ],
            [
                'name'       => 'I Made Karma',
                'phone'      => '081234560003',
                'email'      => 'kasi.kesejahteraan@desapunggul.id',
                'department' => 'Kasi Kesejahteraan',
                'role'       => 'pic',
                'password'   => Hash::make('Staff@2026'),
            ],
            [
                'name'       => 'Ni Ketut Sari',
                'phone'      => '081234560004',
                'email'      => 'sekretaris@desapunggul.id',
                'department' => 'Sekretaris Desa',
                'role'       => 'pic',
                'password'   => Hash::make('Staff@2026'),
            ],
            [
                'name'       => 'I Gede Artha',
                'phone'      => '081234560005',
                'email'      => 'kepaladesa@desapunggul.id',
                'department' => 'Kepala Desa',
                'role'       => 'kepala_desa',
                'password'   => Hash::make('Kepala@2026'),
            ],
        ];

        foreach ($staff as $member) {
            User::updateOrCreate(
                ['phone' => $member['phone']],
                $member
            );
        }

        echo "5 PIC staff accounts seeded.\n";
        echo "Password for all PIC: Staff@2026\n";
        echo "Password for Kepala Desa: Kepala@2026\n";
    }
}
