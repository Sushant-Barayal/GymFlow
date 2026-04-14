<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Member;
use App\Models\PricingPlan;
use App\Models\Program;
use App\Models\Testimonial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicContentController extends Controller
{
    public function programs(): JsonResponse
    {
        $programs = Program::query()
            ->where('is_active', true)
            ->with(['level', 'tags'])
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $programs]);
    }

    public function pricingPlans(): JsonResponse
    {
        return response()->json([
            'data' => PricingPlan::query()->where('is_active', true)->orderBy('price')->get(),
        ]);
    }

    public function faqs(): JsonResponse
    {
        return response()->json([
            'data' => Faq::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function testimonials(): JsonResponse
    {
        return response()->json([
            'data' => Testimonial::query()->where('is_active', true)->latest()->get(),
        ]);
    }

    public function stats(): JsonResponse
    {
        return response()->json([
            'data' => [
                'active_members' => Member::query()->where('status', 'Active')->count(),
                'total_programs' => Program::query()->where('is_active', true)->count(),
                'avg_rating' => round((float) Testimonial::query()->where('is_active', true)->avg('rating'), 1),
            ],
        ]);
    }
}
