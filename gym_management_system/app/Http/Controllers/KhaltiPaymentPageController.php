<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class KhaltiPaymentPageController extends Controller
{
    public function result(Request $request): View
    {
        $status = strtolower((string) $request->query('status', 'failed'));

        if (! in_array($status, ['success', 'failed', 'pending'], true)) {
            $status = 'failed';
        }

        $defaultMessage = match ($status) {
            'success' => 'Your payment was completed successfully.',
            'pending' => 'Your payment is being verified. Please check again shortly.',
            default => 'Your payment could not be completed.',
        };

        return view('payments.khalti-result', [
            'status' => $status,
            'reference' => (string) $request->query('reference', ''),
            'gatewayStatus' => (string) $request->query('khalti_status', ''),
            'message' => (string) $request->query('message', $defaultMessage),
        ]);
    }
}
