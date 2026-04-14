<?php

namespace Database\Seeders;

use App\Models\Member;
use Illuminate\Database\Seeder;

class MemberSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Member::query()->create([
            'name' => 'Dewansha Dongol',
            'email' => 'dewansha.dongol@example.com',
            'phone' => '9811100011',
            'plan' => 'Premium',
            'status' => 'Active',
            'joined_at' => now()->subDays(6)->toDateString(),
        ]);

        Member::query()->create([
            'name' => 'Bhavesh Sharma',
            'email' => 'bhavesh.sharma@example.com',
            'phone' => '9811100012',
            'plan' => 'Standard',
            'status' => 'Active',
            'joined_at' => now()->subDays(7)->toDateString(),
        ]);

        Member::query()->create([
            'name' => 'Priya Thapa',
            'email' => 'priya.thapa@example.com',
            'phone' => '9811100013',
            'plan' => 'Premium',
            'status' => 'Active',
            'joined_at' => now()->subDays(9)->toDateString(),
        ]);

        Member::query()->create([
            'name' => 'Rohan Karki',
            'email' => 'rohan.karki@example.com',
            'phone' => '9811100014',
            'plan' => 'Basic',
            'status' => 'Expired',
            'joined_at' => now()->subDays(14)->toDateString(),
        ]);

        Member::query()->create([
            'name' => 'Sita Rai',
            'email' => 'sita.rai@example.com',
            'phone' => '9811100015',
            'plan' => 'Standard',
            'status' => 'Active',
            'joined_at' => now()->subDays(15)->toDateString(),
        ]);

        Member::query()->create([
            'name' => 'Arun Poudel',
            'email' => 'arun.poudel@example.com',
            'phone' => '9811100016',
            'plan' => 'Premium',
            'status' => 'Expiring',
            'joined_at' => now()->subDays(20)->toDateString(),
        ]);

        Member::query()->create([
            'name' => 'Nisha Basnet',
            'email' => 'nisha.basnet@example.com',
            'phone' => '9811100017',
            'plan' => 'Standard',
            'status' => 'Expiring',
            'joined_at' => now()->subDays(24)->toDateString(),
        ]);

        Member::query()->create([
            'name' => 'Kiran Lama',
            'email' => 'kiran.lama@example.com',
            'phone' => '9811100018',
            'plan' => 'Basic',
            'status' => 'Expiring',
            'joined_at' => now()->subDays(26)->toDateString(),
        ]);

        Member::factory()->count(20)->create();
    }
}
