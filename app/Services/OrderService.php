<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Calcula el carrito con precios y existencias reales.
     * $items: [['variant_id' => 1, 'qty' => 2], ...]
     */
    public function quote(array $items, ?string $couponCode = null, bool $lock = false): array
    {
        $qtys = collect($items)->groupBy('variant_id')->map(fn ($g) => (int) $g->sum('qty'));
        $q = ProductVariant::with(['product' => fn ($p) => $p->with('images', 'category')])->whereIn('id', $qtys->keys());
        if ($lock) $q->lockForUpdate();
        $variants = $q->get()->keyBy('id');

        $lines = [];
        $problems = [];
        foreach ($qtys as $variantId => $qty) {
            $v = $variants->get($variantId);
            $p = $v?->product;
            if (! $v || ! $p || ! $p->is_active || ! $p->category?->is_active) {
                $problems[] = 'Un producto de tu carrito ya no está disponible.';
                continue;
            }
            if ($v->stock < $qty) {
                $problems[] = $v->stock > 0
                    ? "Solo quedan {$v->stock} de «{$p->name}» ({$v->label})."
                    : "«{$p->name}» ({$v->label}) se agotó.";
                continue;
            }
            $lines[] = [
                'variant' => $v, 'product' => $p, 'qty' => $qty,
                'price' => $p->price, 'total' => round($p->price * $qty, 2),
            ];
        }

        $subtotal = round(collect($lines)->sum('total'), 2);
        $discount = 0;
        $coupon = null;
        $couponError = null;
        if ($couponCode) {
            $coupon = Coupon::where('code', strtoupper(trim($couponCode)))->first();
            $couponError = $coupon ? $coupon->problemFor($subtotal) : 'El cupón no existe.';
            if ($couponError) $coupon = null;
            else $discount = $coupon->discountFor($subtotal);
        }

        $freeFrom = (float) Setting::value('free_shipping_from');
        $shipping = ($subtotal - $discount) >= $freeFrom || $subtotal == 0 ? 0 : (float) Setting::value('shipping_cost');

        return [
            'lines' => $lines,
            'problems' => $problems,
            'coupon' => $coupon,
            'coupon_error' => $couponError,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => $shipping,
            'total' => round($subtotal - $discount + $shipping, 2),
        ];
    }

    public function place(array $data, ?User $user): Order
    {
        return DB::transaction(function () use ($data, $user) {
            $quote = $this->quote($data['items'], $data['coupon_code'] ?? null, true);
            if ($quote['problems']) {
                throw ValidationException::withMessages(['items' => $quote['problems']]);
            }
            if (! empty($data['coupon_code']) && $quote['coupon_error']) {
                throw ValidationException::withMessages(['coupon_code' => $quote['coupon_error']]);
            }

            $order = Order::create([
                'user_id' => $user?->id,
                'token' => Str::random(32),
                'customer_name' => $data['customer_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'street' => $data['street'],
                'city' => $data['city'],
                'state' => $data['state'],
                'zip' => $data['zip'],
                'notes' => $data['notes'] ?? null,
                'subtotal' => $quote['subtotal'],
                'discount' => $quote['discount'],
                'shipping' => $quote['shipping'],
                'total' => $quote['total'],
                'coupon_code' => $quote['coupon']?->code,
                'payment_method' => $data['payment_method'],
                // El pago con tarjeta es simulado: se aprueba al momento
                'status' => $data['payment_method'] === 'tarjeta' ? 'pagado' : 'pendiente',
            ]);

            foreach ($quote['lines'] as $l) {
                $order->items()->create([
                    'product_id' => $l['product']->id,
                    'variant_id' => $l['variant']->id,
                    'product_name' => $l['product']->name,
                    'variant_label' => $l['variant']->label,
                    'price' => $l['price'],
                    'qty' => $l['qty'],
                    'total' => $l['total'],
                ]);
                $l['variant']->decrement('stock', $l['qty']);
                $l['product']->increment('sold_count', $l['qty']);
            }
            $quote['coupon']?->increment('used_count');

            return $order;
        });
    }

    /** Cambia el estado; al cancelar regresa las piezas al inventario. */
    public function changeStatus(Order $order, string $status, ?string $tracking = null): Order
    {
        if ($order->status === 'cancelado' && $status !== 'cancelado') {
            throw ValidationException::withMessages(['status' => 'Un pedido cancelado no se puede reabrir.']);
        }

        return DB::transaction(function () use ($order, $status, $tracking) {
            if ($status === 'cancelado' && $order->status !== 'cancelado') {
                foreach ($order->items as $item) {
                    if ($item->variant_id) ProductVariant::whereKey($item->variant_id)->increment('stock', $item->qty);
                    if ($item->product_id) Product::withTrashed()->whereKey($item->product_id)->where('sold_count', '>=', $item->qty)->decrement('sold_count', $item->qty);
                }
            }
            $order->status = $status;
            if ($tracking !== null) $order->tracking_number = $tracking ?: null;
            $order->save();
            return $order;
        });
    }
}
