<?php

namespace App\Livewire\Dashboard;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Help | GymFlow Admin')]
class HelpIndex extends Component
{
    public array $faqs = [
        [
            'question' => 'How do I register a new member?',
            'answer' => 'Go to Members, click Add Member, fill in plan and status, then submit. The member appears instantly in the listing.',
            'category' => 'Members',
        ],
        [
            'question' => 'How do I manage membership renewals?',
            'answer' => 'Use Members filters for Expiring and update the record after payment is confirmed to keep renewal tracking accurate.',
            'category' => 'Billing',
        ],
        [
            'question' => 'How do I schedule a class?',
            'answer' => 'Use Quick Actions on the dashboard and assign a trainer, time slot, and capacity before publishing the class.',
            'category' => 'Classes',
        ],
        [
            'question' => 'How do I export payment or attendance reports?',
            'answer' => 'Open Finance reports and choose your date range, then export to share with management or accounting.',
            'category' => 'Reports',
        ],
        [
            'question' => 'Can I track pending applications quickly?',
            'answer' => 'Yes, visit Membership Applications and filter by Pending, then approve or reject directly from the action column.',
            'category' => 'Applications',
        ],
    ];

    public function render()
    {
        return view('livewire.dashboard.help-index');
    }
}
