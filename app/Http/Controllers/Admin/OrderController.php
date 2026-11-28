<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => ['nullable', Rule::in(Order::STATUSES)],
            'from' => 'nullable|date',
            'to' => 'nullable|date',
            'per_page' => 'nullable|integer|min:5|max:100',
        ]);

        $q = Order::withCount('items')
            ->when($f['q'] ?? null, function ($q, $t) {
                $id = (int) preg_replace('/\D/', '', $t);
                $q->where(fn ($w) => $w->where('customer_name', 'like', "%$t%")->orWhere('email', 'like', "%$t%")
                    ->when($id, fn ($w) => $w->orWhere('id', $id)));
            })
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($f['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($f['to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest('id');

        $counts = Order::selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');

        return ['counts' => $counts] + $q->paginate($f['per_page'] ?? 15)->toArray();
    }

    public function show(Order $order)
    {
        return $order->load('items.product.images', 'items.product.category:id,icon,color', 'user:id,name,email');
    }

    public function update(Request $request, Order $order, OrderService $orders)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
            'tracking_number' => 'nullable|string|max:60',
        ]);
        return $orders->changeStatus($order, $data['status'], $data['tracking_number'] ?? '')->load('items.product.images', 'items.product.category:id,icon,color');
    }
}
