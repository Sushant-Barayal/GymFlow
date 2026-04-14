<?php

namespace Database\Seeders;

use App\Models\MembershipApplication;
use Illuminate\Database\Seeder;

class MembershipApplicationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $applications = [
            ['name' => 'Sameer Joshi', 'email' => 'sameer.joshi@example.com', 'phone' => '9812200101', 'plan' => 'Premium', 'status' => 'Pending', 'note' => 'Interested in evening HIIT classes.'],
            ['name' => 'Bina Maharjan', 'email' => 'bina.maharjan@example.com', 'phone' => '9812200102', 'plan' => 'Standard', 'status' => 'Approved', 'note' => 'Needs a female trainer for onboarding.'],
            ['name' => 'Suresh Pandey', 'email' => 'suresh.pandey@example.com', 'phone' => '9812200103', 'plan' => 'Basic', 'status' => 'Rejected', 'note' => 'Application missing contact proof.'],
            ['name' => 'Manisha Sthapit', 'email' => 'manisha.sthapit@example.com', 'phone' => '9812200104', 'plan' => 'Premium', 'status' => 'Pending', 'note' => 'Asked for personal training package info.'],
            ['name' => 'Prakash Adhikari', 'email' => 'prakash.adhikari@example.com', 'phone' => '9812200105', 'plan' => 'Standard', 'status' => 'Approved', 'note' => 'Corporate referral applicant.'],
            ['name' => 'Rupa Shrestha', 'email' => 'rupa.shrestha@example.com', 'phone' => '9812200106', 'plan' => 'Basic', 'status' => 'Pending', 'note' => 'Requested monthly payment split.'],
            ['name' => 'Hari Bhattarai', 'email' => 'hari.bhattarai@example.com', 'phone' => '9812200107', 'plan' => 'Premium', 'status' => 'Rejected', 'note' => 'Duplicate form submitted thrice.'],
            ['name' => 'Laxmi Tamang', 'email' => 'laxmi.tamang@example.com', 'phone' => '9812200108', 'plan' => 'Standard', 'status' => 'Pending', 'note' => 'Needs weekend schedule details.'],
        ];

        foreach ($applications as $index => $application) {
            MembershipApplication::query()->create([
                ...$application,
                'applied_at' => now()->subDays(2 + $index)->toDateString(),
            ]);
        }

        MembershipApplication::factory()->count(12)->create();
    }
}
