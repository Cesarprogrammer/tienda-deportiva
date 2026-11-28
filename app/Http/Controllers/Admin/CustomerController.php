<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate(['q' => 'nullable|string|max:100', 'per_page' => 'nullable|integer|min:5|max:100']);
        $sold = ['pagado', 'enviado', 'entregado'];

        return User::where('role', 'cliente')
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%$t%")->orWhere('email', 'like', "%$t%")->orWhere('phone', 'like', "%$t%")))
            ->withCount('orders')
            ->withSum(['orders as spent' => fn ($o) => $o->whereIn('status', $sold)], 'total')
            ->withMax('orders as last_order_at', 'created_at')
            ->latest('id')
            ->paginate($f['per_page'] ?? 15);
    }

    public function show(User $customer)
    {
        abort_unless($customer->role === 'cliente', 404);
        return [
            'customer' => $customer,
            'orders' => Order::where('user_id', $customer->id)->withCount('items')->latest('id')->get(),
        ];
    }

    public function update(Request $request, User $customer)
    {
        abort_unless($customer->role === 'cliente', 404);
        $customer->update($request->validate(['is_active' => 'required|boolean']));
        if (! $customer->is_active) $customer->tokens()->delete();
        return $customer;
    }
}
