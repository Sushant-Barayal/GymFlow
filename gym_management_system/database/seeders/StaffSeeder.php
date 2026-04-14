<?php

namespace Database\Seeders;

use App\Models\Staff;
use Illuminate\Database\Seeder;

class StaffSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $staffMembers = [
            ['name' => 'Anita Gurung', 'email' => 'anita.gurung@gymflow.com', 'phone' => '9801001001', 'role' => 'Admin', 'status' => 'Active'],
            ['name' => 'Bikash Shrestha', 'email' => 'bikash.shrestha@gymflow.com', 'phone' => '9801001002', 'role' => 'Manager', 'status' => 'Active'],
            ['name' => 'Pooja Magar', 'email' => 'pooja.magar@gymflow.com', 'phone' => '9801001003', 'role' => 'Trainer', 'status' => 'Active'],
            ['name' => 'Raj Tamang', 'email' => 'raj.tamang@gymflow.com', 'phone' => '9801001004', 'role' => 'Trainer', 'status' => 'Active'],
            ['name' => 'Sunita Karki', 'email' => 'sunita.karki@gymflow.com', 'phone' => '9801001005', 'role' => 'Receptionist', 'status' => 'Active'],
            ['name' => 'Dipesh Rai', 'email' => 'dipesh.rai@gymflow.com', 'phone' => '9801001006', 'role' => 'Manager', 'status' => 'Inactive'],
            ['name' => 'Kabita Thapa', 'email' => 'kabita.thapa@gymflow.com', 'phone' => '9801001007', 'role' => 'Receptionist', 'status' => 'Active'],
            ['name' => 'Proton Dongol', 'email' => 'proton.dongol@gymflow.com', 'phone' => '9801001008', 'role' => 'Trainer', 'status' => 'Inactive'],
        ];

        foreach ($staffMembers as $index => $staff) {
            Staff::query()->create([
                ...$staff,
                'joined_at' => now()->subDays(40 + ($index * 7))->toDateString(),
            ]);
        }

        Staff::factory()->count(12)->create();
    }
}
