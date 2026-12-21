<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Stripe;
use Stripe\Webhook;

class PaymentController extends Controller
{
    public function create(Request $request)
    {
        $validated = $request->validate([
            'orderId'   => 'required|string|max:100',
            'sourceApp' => 'nullable|string|max:50',
            'amount'    => 'required|numeric|min:0.5',
            'currency'  => 'required|string|in:USD,LKR',
            'returnUrl' => 'nullable|url|max:500',
            'cancelUrl' => 'nullable|url|max:500',
        ]);

        $currency  = strtoupper($validated['currency']);
        $mode      = config('services.stripe.mode', 'sandbox');
        $sourceApp = $validated['sourceApp'] ?? 'ecommerce-web';
        $returnUrl = $validated['returnUrl'] ?? null;

        if ($currency !== 'USD') {
            return response()->json([
                'message' => 'LKR / PayHere gateway is not available yet.',
            ], 400);
        }

        $secret = config('services.stripe.secret');

        if (!$secret) {
            return response()->json([
                'message' => 'Stripe secret key is not configured.',
            ], 500);
        }

        try {
            Stripe::setApiKey($secret);

            $amountInCents = (int) round(((float) $validated['amount']) * 100);

            $successUrl = url('/payment/success')
                . '?orderId=' . urlencode($validated['orderId'])
                . '&session_id={CHECKOUT_SESSION_ID}';

            $cancelUrl = !empty($validated['cancelUrl'])
                ? $validated['cancelUrl']
                : (url('/payment/cancel') . '?orderId=' . urlencode($validated['orderId']));

            $session = Session::create([
                'mode'       => 'payment',
                'line_items' => [[
                    'price_data' => [
                        'currency'     => 'usd',
                        'unit_amount'  => $amountInCents,
                        'product_data' => [
                            'name' => 'Order #' . $validated['orderId'],
                        ],
                    ],
                    'quantity' => 1,
                ]],
                'success_url' => $successUrl,
                'cancel_url'  => $cancelUrl,
                'metadata'    => [
                    'order_id'   => $validated['orderId'],
                    'source_app' => $sourceApp,
                    'return_url' => $returnUrl ?? '',
                    'cancel_url' => $cancelUrl,
                    'mode'       => $mode,
                ],
            ]);

            DB::beginTransaction();

            $payment = Payment::create([
                'order_id'               => $validated['orderId'],
                'source_app'             => $sourceApp,
                'gateway'                => 'stripe',
                'payment_method'         => 'hosted_checkout',
                'amount'                 => $validated['amount'],
                'currency'               => 'USD',
                'status'                 => 'pending',
                'gateway_transaction_id' => $session->id,
                'return_url'             => $returnUrl,
                'mode'                   => $mode,
            ]);

            DB::commit();

            return response()->json([
                'paymentId'   => $payment->id,
                'orderId'     => $payment->order_id,
                'sourceApp'   => $payment->source_app,
                'gateway'     => $payment->gateway,
                'amount'      => $payment->amount,
                'currency'    => $payment->currency,
                'status'      => $payment->status,
                'checkoutUrl' => $session->url,
            ], 201);
        } catch (ApiErrorException $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            Log::error('Stripe Checkout Session creation failed', [
                'order_id' => $validated['orderId'],
                'error'    => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Failed to create Stripe checkout session.',
            ], 502);
        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            Log::error('Payment initiation unexpected error', [
                'order_id' => $validated['orderId'],
                'error'    => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Something went wrong while initiating payment.',
            ], 500);
        }
    }

    public function status($paymentId)
    {
        $payment = Payment::find($paymentId);

        if (!$payment) {
            return response()->json([
                'message' => 'Payment record not found.',
            ], 404);
        }

        return response()->json([
            'paymentId' => $payment->id,
            'orderId'   => $payment->order_id,
            'sourceApp' => $payment->source_app,
            'gateway'   => $payment->gateway,
            'amount'    => $payment->amount,
            'currency'  => $payment->currency,
            'status'    => $payment->status,
        ]);
    }

    public function handleStripeWebhook(Request $request)
    {
        $payload       = $request->getContent();
        $sigHeader     = $request->header('Stripe-Signature');
        $webhookSecret = config('services.stripe.webhook_secret');

        if ($webhookSecret) {
            try {
                $event = Webhook::constructEvent($payload, $sigHeader, $webhookSecret);
            } catch (\UnexpectedValueException $e) {
                Log::warning('Invalid Stripe webhook payload');
                return response()->json(['message' => 'Invalid payload'], 400);
            } catch (SignatureVerificationException $e) {
                Log::warning('Invalid Stripe webhook signature');
                return response()->json(['message' => 'Invalid signature'], 400);
            }
        } else {
            if (!app()->environment('local')) {
                Log::error('Stripe webhook secret is missing in non-local environment');
                return response()->json(['message' => 'Webhook signature secret not configured'], 500);
            }

            $data = json_decode($payload, true);
            if (!is_array($data) || empty($data['type']) || empty($data['data']['object'])) {
                return response()->json(['message' => 'Invalid webhook JSON'], 400);
            }

            $event = (object) [
                'type' => $data['type'],
                'data' => (object) [
                    'object' => (object) $data['data']['object'],
                ],
            ];
        }

        $object        = $event->data->object;
        $transactionId = $object->id ?? null;

        if (!$transactionId) {
            return response()->json(['message' => 'Missing transaction ID'], 400);
        }

        try {
            DB::beginTransaction();

            $payment = Payment::where('gateway_transaction_id', $transactionId)
                ->lockForUpdate()
                ->first();

            if (!$payment && !empty($object->payment_intent)) {
                $payment = Payment::where('gateway_transaction_id', $object->payment_intent)
                    ->lockForUpdate()
                    ->first();
            }

            if (!$payment) {
                DB::rollBack();
                return response()->json(['message' => 'Payment record not found'], 404);
            }

            if ($payment->status !== 'paid') {
                if ($event->type === 'checkout.session.completed') {
                    if (($object->payment_status ?? 'paid') === 'paid') {
                        $payment->update(['status' => 'paid']);
                    }
                } elseif ($event->type === 'payment_intent.succeeded') {
                    $payment->update(['status' => 'paid']);
                } elseif (
                    in_array($event->type, ['payment_intent.payment_failed', 'checkout.session.expired'], true)
                    && $payment->status !== 'failed'
                ) {
                    $payment->update(['status' => 'failed']);
                }
            }

            DB::commit();

            return response()->json(['received' => true], 200);
        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            Log::error('Stripe webhook processing error', [
                'transaction_id' => $transactionId,
                'event_type'     => $event->type ?? null,
                'error'          => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Webhook processing failed'], 500);
        }
    }
}
