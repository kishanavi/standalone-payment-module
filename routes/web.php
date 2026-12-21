<?php

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Stripe\Checkout\Session;
use Stripe\Stripe;

Route::get('/payment/success', function (Request $request) {
    $sessionId = $request->query('session_id');
    $orderId   = $request->query('orderId');

    $payment = null;
    if ($sessionId) {
        $payment = Payment::where('gateway_transaction_id', $sessionId)->first();
    }
    if (!$payment && $orderId) {
        $payment = Payment::where('order_id', $orderId)->latest()->first();
    }

    $status    = $payment->status ?? 'pending';
    $returnUrl = $payment->return_url
        ?? ($request->query('returnUrl') ?: $request->query('return_url') ?: '');

    if ($sessionId && config('services.stripe.secret')) {
        try {
            Stripe::setApiKey(config('services.stripe.secret'));
            $session = Session::retrieve($sessionId);

            if (($session->payment_status ?? '') === 'paid') {
                $status = 'paid';
            }

            if (!$returnUrl && !empty($session->metadata->return_url)) {
                $returnUrl = $session->metadata->return_url;
            }
        } catch (\Throwable $e) {
            // Keep existing status fallback
        }
    }

    if ($returnUrl) {
        $separator = str_contains($returnUrl, '?') ? '&' : '?';
        $targetUrl = $returnUrl
            . $separator
            . 'orderId=' . urlencode($orderId ?? ($payment->order_id ?? ''))
            . '&paymentStatus=' . urlencode($status);

        return redirect($targetUrl);
    }

    return response()->json([
        'orderId'       => $orderId ?? ($payment->order_id ?? null),
        'paymentStatus' => $status,
        'message'       => 'Payment completed. You can close this window or return to the store.',
    ]);
});

Route::get('/payment/cancel', function (Request $request) {
    $orderId   = $request->query('orderId');
    $payment   = $orderId ? Payment::where('order_id', $orderId)->latest()->first() : null;
    $returnUrl = $payment->return_url
        ?? ($request->query('returnUrl') ?: $request->query('return_url') ?: '');

    if ($returnUrl) {
        $separator = str_contains($returnUrl, '?') ? '&' : '?';
        $targetUrl = $returnUrl
            . $separator
            . 'orderId=' . urlencode($orderId ?? ($payment->order_id ?? ''))
            . '&paymentStatus=cancelled';

        return redirect($targetUrl);
    }

    return response()->json([
        'orderId'       => $orderId ?? ($payment->order_id ?? null),
        'paymentStatus' => 'cancelled',
        'message'       => 'Payment was cancelled.',
    ]);
});
