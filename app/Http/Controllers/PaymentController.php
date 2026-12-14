<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;

class PaymentController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function esewaSuccess(Request $request): RedirectResponse
    {
        $raw = $request->query('data', '');
        if ($raw === '') {
            return Redirect::to(env('FRONTEND_URL', 'http://localhost:5173').'/payment/failed?reason=missing_data');
        }

        $decoded = base64_decode($raw, true);
        if ($decoded === false) {
            return Redirect::to(env('FRONTEND_URL', 'http://localhost:5173').'/payment/failed?reason=invalid_encoding');
        }

        $data = json_decode($decoded, true);
        if (! $data || ! isset($data['transaction_uuid'])) {
            return Redirect::to(env('FRONTEND_URL', 'http://localhost:5173').'/payment/failed?reason=invalid_payload');
        }

        $verified = $this->orders->verifyEsewa($data);
        if (! $verified['valid']) {
            return Redirect::to(env('FRONTEND_URL', 'http://localhost:5173').'/payment/failed?reason='.urlencode($verified['reason'] ?? 'verification_failed'));
        }

        $order = Order::where('esewa_transaction_uuid', $verified['transaction_uuid'])->first();
        if (! $order) {
            return Redirect::to(env('FRONTEND_URL', 'http://localhost:5173').'/payment/failed?reason=order_not_found');
        }

        if ($order->payment_status === 'completed') {
            return Redirect::to(env('FRONTEND_URL', 'http://localhost:5173').'/payment/success?order='.$order->id);
        }

        $this->orders->markPaymentCompleted($order, $data['transaction_code'] ?? null);

        return Redirect::to(env('FRONTEND_URL', 'http://localhost:5173').'/payment/success?order='.$order->id);
    }

    public function esewaFailure(Request $request): RedirectResponse
    {
        $transactionUuid = $request->query('transaction_uuid', null);
        if ($transactionUuid) {
            $order = Order::where('esewa_transaction_uuid', $transactionUuid)->first();
            if ($order) {
                $this->orders->markPaymentFailed($order);
            }
        }

        return Redirect::to(env('FRONTEND_URL', 'http://localhost:5173').'/payment/failed?provider=esewa');
    }

    public function khaltiReturn(Request $request): RedirectResponse
    {
        $pidx = $request->query('pidx', null);
        if (! $pidx) {
            return Redirect::to(env('FRONTEND_URL', 'http://localhost:5173').'/payment/failed?reason=missing_pidx');
        }

        $order = Order::where('pidx', $pidx)->first();
        if (! $order) {
            return Redirect::to(env('FRONTEND_URL', 'http://localhost:5173').'/payment/failed?reason=order_not_found');
        }

        if ($order->payment_status === 'completed') {
            return Redirect::to(env('FRONTEND_URL', 'http://localhost:5173').'/payment/success?order='.$order->id);
        }

        $verified = $this->orders->verifyKhalti($pidx);
        if (! $verified['valid']) {
            return Redirect::to(env('FRONTEND_URL', 'http://localhost:5173').'/payment/failed?reason='.urlencode($verified['reason'] ?? 'verification_failed'));
        }

        $this->orders->markPaymentCompleted($order, $verified['transaction_id']);

        return Redirect::to(env('FRONTEND_URL', 'http://localhost:5173').'/payment/success?order='.$order->id);
    }
}
