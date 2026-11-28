<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Pedidos del cliente con sesión. */
class AccountController extends Controller
{
    public function orders(Request $request)
    {
        return $request->user()->orders()->withCount('items')->with('items:id,order_id,product_id,qty', 'items.product.images', 'items.product.category:id,icon,color')
            ->latest('id')->paginate(10);
    }

    public function order(Request $request, int $id)
    {
        $order = $request->user()->orders()->with('items.product.images', 'items.product.category:id,icon,color')->findOrFail($id);
        return $order->makeVisible('token');
    }
}
