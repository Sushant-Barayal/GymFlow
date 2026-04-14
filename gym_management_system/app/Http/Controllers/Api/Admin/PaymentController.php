<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        return response()->json(Payment::query()->with('user:id,name,email')->latest()->paginate(20));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'reference' => ['required', 'string', 'max:255', 'unique:payments,reference'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['nullable', 'string', 'max:10'],
            'status' => ['required', 'string', 'max:20'],
            'due_date' => ['nullable', 'date'],
            'paid_at' => ['nullable', 'date'],
            'meta' => ['nullable', 'array'],
        ]);

        $item = Payment::query()->create($validated);

        return response()->json(['data' => $item], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Payment $payment): JsonResponse
    {
        return response()->json(['data' => $payment]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Payment $payment): JsonResponse
    {
        $validated = $request->validate([
            'reference' => ['sometimes', 'string', 'max:255', 'unique:payments,reference,'.$payment->id],
            'amount' => ['sometimes', 'numeric', 'min:0.01'],
            'currency' => ['nullable', 'string', 'max:10'],
            'status' => ['sometimes', 'string', 'max:20'],
            'due_date' => ['nullable', 'date'],
            'paid_at' => ['nullable', 'date'],
            'meta' => ['nullable', 'array'],
        ]);

        $payment->update($validated);

        return response()->json(['data' => $payment]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Payment $payment): JsonResponse
    {
        $payment->delete();

        return response()->json(['message' => 'Payment deleted successfully.']);
    }
}
