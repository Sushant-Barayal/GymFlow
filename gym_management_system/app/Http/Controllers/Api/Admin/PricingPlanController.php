<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\PricingPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PricingPlanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        return response()->json(PricingPlan::query()->latest()->paginate(15));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:pricing_plans,slug'],
            'price' => ['required', 'numeric', 'min:0'],
            'billing_cycle' => ['nullable', 'string', 'max:30'],
            'features' => ['nullable', 'array'],
            'is_popular' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $item = PricingPlan::query()->create($validated);

        return response()->json(['data' => $item], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(PricingPlan $pricingPlan): JsonResponse
    {
        return response()->json(['data' => $pricingPlan]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PricingPlan $pricingPlan): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:255', 'unique:pricing_plans,slug,'.$pricingPlan->id],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'billing_cycle' => ['nullable', 'string', 'max:30'],
            'features' => ['nullable', 'array'],
            'is_popular' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $pricingPlan->update($validated);

        return response()->json(['data' => $pricingPlan]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PricingPlan $pricingPlan): JsonResponse
    {
        $pricingPlan->delete();

        return response()->json(['message' => 'Pricing plan deleted successfully.']);
    }
}
