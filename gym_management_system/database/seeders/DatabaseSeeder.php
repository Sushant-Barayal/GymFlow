<?php

namespace Database\Seeders;

use App\Models\ClassSession;
use App\Models\Faq;
use App\Models\HelpTopic;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\PricingPlan;
use App\Models\Program;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::query()->updateOrCreate([
            'email' => 'admin@admin.com',
        ], [
            'name' => 'GymFlow Admin',
            'role' => 'Admin',
            'phone' => '9800000000',
            'email_verified_at' => now(),
            'password' => Hash::make('admin@123'),
            'settings' => ['notifications' => true],
        ]);

        $memberUser = User::query()->updateOrCreate([
            'email' => 'member@gymflow.com',
        ], [
            'name' => 'GymFlow Member',
            'role' => 'Member',
            'phone' => '9810000000',
            'email_verified_at' => now(),
            'password' => Hash::make('member@123'),
            'settings' => ['notifications' => true],
        ]);

        Membership::query()->updateOrCreate([
            'user_id' => $memberUser->id,
        ], [
            'plan' => 'Premium',
            'status' => 'Active',
            'started_at' => now()->subMonth()->toDateString(),
            'expires_at' => now()->addMonth()->toDateString(),
            'auto_renew' => true,
        ]);

        $programs = [
            ['name' => 'Strength Training', 'slug' => 'strength-training', 'description' => 'Build strength with progressive resistance workouts.', 'trainer' => 'Anita Gurung', 'schedule' => 'Mon-Wed-Fri 6:00 PM', 'duration' => '60 mins', 'capacity' => 20, 'is_active' => true],
            ['name' => 'HIIT Blast', 'slug' => 'hiit-blast', 'description' => 'High-intensity interval training for fat loss.', 'trainer' => 'Raj Tamang', 'schedule' => 'Tue-Thu 7:00 AM', 'duration' => '45 mins', 'capacity' => 18, 'is_active' => true],
            ['name' => 'Yoga Flow', 'slug' => 'yoga-flow', 'description' => 'Mobility and mindfulness through guided yoga.', 'trainer' => 'Pooja Magar', 'schedule' => 'Daily 6:30 AM', 'duration' => '50 mins', 'capacity' => 25, 'is_active' => true],
        ];

        foreach ($programs as $programData) {
            Program::query()->updateOrCreate(['slug' => $programData['slug']], $programData);
        }

        $pricingPlans = [
            ['name' => 'Basic', 'slug' => 'basic', 'price' => 49.00, 'billing_cycle' => 'monthly', 'features' => ['Gym floor access', 'Locker access'], 'is_popular' => false, 'is_active' => true],
            ['name' => 'Standard', 'slug' => 'standard', 'price' => 79.00, 'billing_cycle' => 'monthly', 'features' => ['All basic features', 'Group classes', '1 trainer consult'], 'is_popular' => true, 'is_active' => true],
            ['name' => 'Premium', 'slug' => 'premium', 'price' => 119.00, 'billing_cycle' => 'monthly', 'features' => ['All standard features', 'Unlimited classes', 'Priority support'], 'is_popular' => false, 'is_active' => true],
        ];

        foreach ($pricingPlans as $planData) {
            PricingPlan::query()->updateOrCreate(['slug' => $planData['slug']], $planData);
        }

        $faqs = [
            ['question' => 'Can I freeze my membership?', 'answer' => 'Yes, memberships can be frozen for up to 30 days each quarter.', 'sort_order' => 1, 'is_active' => true],
            ['question' => 'Do you provide trainer support?', 'answer' => 'Yes, trainer guidance is included based on your selected plan.', 'sort_order' => 2, 'is_active' => true],
            ['question' => 'How do I book a class?', 'answer' => 'Use the member dashboard class module to book available sessions.', 'sort_order' => 3, 'is_active' => true],
        ];

        foreach ($faqs as $faqData) {
            Faq::query()->updateOrCreate(['question' => $faqData['question']], $faqData);
        }

        $testimonials = [
            ['name' => 'Dewansha Dongol', 'title' => 'Premium Member', 'quote' => 'GymFlow helped me stay consistent and strong.', 'rating' => 5, 'is_active' => true],
            ['name' => 'Bhavesh Sharma', 'title' => 'Standard Member', 'quote' => 'Class scheduling and trainers are excellent.', 'rating' => 5, 'is_active' => true],
            ['name' => 'Priya Thapa', 'title' => 'Premium Member', 'quote' => 'The community keeps me motivated every week.', 'rating' => 4, 'is_active' => true],
        ];

        foreach ($testimonials as $testimonialData) {
            Testimonial::query()->updateOrCreate(['name' => $testimonialData['name'], 'quote' => $testimonialData['quote']], $testimonialData);
        }

        HelpTopic::query()->updateOrCreate(['title' => 'Billing'], ['description' => 'Questions related to invoices and payments.', 'is_active' => true]);
        HelpTopic::query()->updateOrCreate(['title' => 'Class Booking'], ['description' => 'Support for booking and cancellation issues.', 'is_active' => true]);
        HelpTopic::query()->updateOrCreate(['title' => 'Membership'], ['description' => 'Plan upgrades, downgrades, and renewals.', 'is_active' => true]);

        $strength = Program::query()->where('slug', 'strength-training')->first();
        $hiit = Program::query()->where('slug', 'hiit-blast')->first();

        if ($strength) {
            ClassSession::query()->updateOrCreate([
                'title' => 'Strength Foundations',
                'starts_at' => now()->addDays(1)->setTime(18, 0),
            ], [
                'program_id' => $strength->id,
                'trainer' => 'Anita Gurung',
                'ends_at' => now()->addDays(1)->setTime(19, 0),
                'capacity' => 20,
                'status' => 'scheduled',
            ]);
        }

        if ($hiit) {
            ClassSession::query()->updateOrCreate([
                'title' => 'Morning HIIT',
                'starts_at' => now()->addDays(2)->setTime(7, 0),
            ], [
                'program_id' => $hiit->id,
                'trainer' => 'Raj Tamang',
                'ends_at' => now()->addDays(2)->setTime(7, 45),
                'capacity' => 18,
                'status' => 'scheduled',
            ]);
        }

        Payment::query()->updateOrCreate([
            'reference' => 'PAY-SEED-001',
        ], [
            'user_id' => $memberUser->id,
            'amount' => 79.00,
            'currency' => 'USD',
            'status' => 'pending',
            'due_date' => now()->addDays(5)->toDateString(),
            'meta' => ['description' => 'Monthly membership renewal'],
        ]);

        Payment::query()->updateOrCreate([
            'reference' => 'PAY-SEED-002',
        ], [
            'user_id' => $memberUser->id,
            'amount' => 79.00,
            'currency' => 'USD',
            'status' => 'paid',
            'due_date' => now()->subMonth()->toDateString(),
            'paid_at' => now()->subMonth()->addDay(),
            'meta' => ['description' => 'Previous monthly membership payment'],
        ]);

        $admin->tokens()->where('name', 'seed-admin-api')->delete();
        $memberUser->tokens()->where('name', 'seed-member-api')->delete();

        $admin->createToken('seed-admin-api');
        $memberUser->createToken('seed-member-api');

        $this->call([
            RolePermissionSeeder::class,
            MemberSeeder::class,
            StaffSeeder::class,
            MembershipApplicationSeeder::class,
        ]);
    }
}
