<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private OrderRepositoryInterface $orders) {}

    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->orders->paginate($perPage, $filters);
    }

    public function get(int $id): Order
    {
        $order = $this->orders->find($id);
        abort_if(! $order, 404, 'Order not found');

        return $order;
    }

    public function place(array $data): array
    {
        // ── Validate stock BEFORE creating the order ──
        foreach ($data['items'] as $item) {
            $product = Product::find($item['id']);
            if (! $product) {
                throw ValidationException::withMessages([
                    'items' => ["Product #{$item['id']} not found."],
                ]);
            }
            if ((int) $product->stock < (int) $item['qty']) {
                throw ValidationException::withMessages([
                    'items' => ["{$product->name} only has {$product->stock} left in stock."],
                ]);
            }
        }

        return DB::transaction(function () use ($data) {
            $order = $this->orders->create([
                'order_number' => 'VM-'.strtoupper(Str::random(8)),
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'] ?? null,
                'shipping_address' => $data['shipping_address'],
                'total' => 0,
                'status' => 'pending',
                'payment_method' => $data['payment_method'] ?? 'cod',
                'payment_status' => 'pending',
            ]);

            $total = 0;
            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['id']);
                $total += $product->price * $item['qty'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $item['qty'],
                ]);
            }

            $order->update(['total' => $total]);

            $payment = null;
            $method = $data['payment_method'] ?? 'cod';

            if ($method === 'esewa') {
                $payment = $this->initiateEsewa($order, $total);
            } elseif ($method === 'khalti') {
                $payment = $this->initiateKhalti($order, $total);
            }

            return [
                'order' => $order->load('items'),
                'payment' => $payment,
            ];
        });
    }

    private function initiateEsewa(Order $order, float $total): array
    {
        $config = Config::get('services.esewa');
        $transactionUuid = 'ord-'.$order->id.'-'.Str::random(8);

        $order->update(['esewa_transaction_uuid' => $transactionUuid]);

        $amount = number_format($total, 2, '.', '');
        $taxAmount = '0.00';
        $serviceCharge = '0.00';
        $deliveryCharge = '0.00';
        $totalAmount = number_format($total, 2, '.', '');
        $productCode = $config['product_code'];
        $signedFieldNames = 'total_amount,transaction_uuid,product_code';

        $message = "total_amount={$totalAmount},transaction_uuid={$transactionUuid},product_code={$productCode}";
        $signature = base64_encode(hash_hmac('sha256', $message, $config['secret_key'], true));

        return [
            'provider' => 'esewa',
            'action' => $config['base_url'].'/api/epay/main/v2/form',
            'method' => 'POST',
            'fields' => [
                'amount' => $amount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'transaction_uuid' => $transactionUuid,
                'product_code' => $productCode,
                'product_service_charge' => $serviceCharge,
                'product_delivery_charge' => $deliveryCharge,
                'success_url' => $config['success_url'],
                'failure_url' => $config['failure_url'],
                'signed_field_names' => $signedFieldNames,
                'signature' => $signature,
            ],
        ];
    }

    private function initiateKhalti(Order $order, float $total): array
    {
        $config = Config::get('services.khalti');
        $amountPaisa = (int) round($total * 100);
        $purchaseOrderId = 'order-'.$order->id;

        $response = Http::withOptions([
            'verify' => 'C:/wamp64/bin/php/php8.4.0/extras/ssl/cacert.pem',
        ])->withHeaders([
            'Authorization' => 'Key '.$config['secret_key'],
            'Content-Type' => 'application/json',
        ])->post($config['base_url'].'/epayment/initiate/', [
            'return_url' => $config['return_url'],
            'website_url' => $config['website_url'],
            'amount' => $amountPaisa,
            'purchase_order_id' => $purchaseOrderId,
            'purchase_order_name' => 'Order '.$order->order_number,
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Khalti payment initiation failed: '.$response->body());
        }

        $data = $response->json();
        $pidx = $data['pidx'] ?? null;

        if (! $pidx) {
            throw new \RuntimeException('Khalti did not return a pidx.');
        }

        $order->update(['pidx' => $pidx]);

        return [
            'provider' => 'khalti',
            'payment_url' => $data['payment_url'],
            'pidx' => $pidx,
        ];
    }

    public function verifyEsewa(array $data): array
    {
        $config = Config::get('services.esewa');
        $signedFieldNames = $data['signed_field_names'] ?? '';
        $fields = explode(',', $signedFieldNames);

        $message = '';
        foreach ($fields as $field) {
            $value = $data[$field] ?? '';
            $message .= $field.'='.$value.',';
        }
        $message = rtrim($message, ',');

        $expectedSignature = base64_encode(hash_hmac('sha256', $message, $config['secret_key'], true));
        $givenSignature = $data['signature'] ?? '';

        if (! hash_equals($expectedSignature, $givenSignature)) {
            return ['valid' => false, 'reason' => 'Invalid signature'];
        }

        if (($data['status'] ?? '') !== 'COMPLETE') {
            return ['valid' => false, 'reason' => 'Payment status is '.($data['status'] ?? 'unknown')];
        }

        return [
            'valid' => true,
            'transaction_uuid' => $data['transaction_uuid'] ?? null,
            'status' => $data['status'],
            'total_amount' => $data['total_amount'] ?? null,
            'transaction_code' => $data['transaction_code'] ?? null,
        ];
    }

    public function verifyKhalti(string $pidx): array
    {
        $config = Config::get('services.khalti');

        $response = Http::withOptions([
            'verify' => 'C:/wamp64/bin/php/php8.4.0/extras/ssl/cacert.pem',
        ])->withHeaders([
            'Authorization' => 'Key '.$config['secret_key'],
            'Content-Type' => 'application/json',
        ])->post($config['base_url'].'/epayment/lookup/', [
            'pidx' => $pidx,
        ]);

        if (! $response->successful()) {
            return ['valid' => false, 'reason' => 'Lookup failed'];
        }

        $data = $response->json();
        $status = $data['status'] ?? '';

        return [
            'valid' => $status === 'Completed',
            'status' => $status,
            'transaction_id' => $data['transaction_id'] ?? null,
            'total_amount' => $data['total_amount'] ?? null,
            'refunded' => $data['refunded'] ?? false,
        ];
    }

    public function markPaymentCompleted(Order $order, ?string $transactionId = null): Order
    {
        return DB::transaction(function () use ($order, $transactionId) {
            $order = Order::lockForUpdate()->find($order->id);

            if ($order->payment_status === 'completed') {
                return $order->fresh('items'); // idempotent
            }

            $order->update([
                'payment_status' => 'completed',
                'status' => 'processing',
                'transaction_id' => $transactionId ?: $order->transaction_id,
            ]);

            $this->reduceStockOnce($order);

            return $order->fresh('items');
        });
    }

    public function markPaymentFailed(Order $order): Order
    {
        $order->update([
            'payment_status' => 'failed',
            'status' => 'cancelled',
        ]);

        return $order->fresh('items');
    }

    public function updateStatus(Order $order, string $status): Order
    {
        return DB::transaction(function () use ($order, $status) {
            $order = Order::lockForUpdate()->find($order->id);
            $order->update(['status' => $status]);

            // COD — reduce stock when admin marks delivered
            if ($status === 'delivered' && $order->payment_method === 'cod' && ! $order->stock_reduced) {
                $order->update(['payment_status' => 'completed']);
                $this->reduceStockOnce($order);
            }

            return $order->fresh('items');
        });
    }

    /**
     * Reduce stock safely — never below 0.
     * Avoids MySQL error 1690 (BIGINT UNSIGNED out of range).
     * Idempotent thanks to $order->stock_reduced flag.
     */
    private function reduceStockOnce(Order $order): void
    {
        if ($order->stock_reduced) {
            return;
        }

        foreach ($order->items as $item) {
            $product = Product::find($item->product_id);
            if (! $product) {
                continue;
            }

            $newStock = max(0, (int) $product->stock - (int) $item->quantity);

            $product->update([
                'stock' => $newStock,
                'in_stock' => $newStock > 0,
            ]);
        }

        $order->update(['stock_reduced' => true]);
    }
}
