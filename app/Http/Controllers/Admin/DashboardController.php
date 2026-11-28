<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /** Estados que cuentan como venta. */
    private const SOLD = ['pagado', 'enviado', 'entregado'];

    public function index(Request $request)
    {
        $days = (int) $request->query('days', 30);
        $days = in_array($days, [7, 30, 90], true) ? $days : 30;
        $from = now()->subDays($days - 1)->startOfDay();
        $prevFrom = $from->copy()->subDays($days);

        $sold = fn () => Order::whereIn('status', self::SOLD);

        $current = $sold()->where('created_at', '>=', $from)->selectRaw('COUNT(*) c, COALESCE(SUM(total),0) s')->first();
        $previous = $sold()->whereBetween('created_at', [$prevFrom, $from])->selectRaw('COUNT(*) c, COALESCE(SUM(total),0) s')->first();

        $byDay = $sold()->where('created_at', '>=', $from)
            ->selectRaw('CAST(created_at AS date) d, SUM(total) s, COUNT(*) c')
            ->groupByRaw('CAST(created_at AS date)')->pluck('s', 'd');
        $series = collect(range(0, $days - 1))->map(function ($i) use ($from, $byDay) {
            $d = $from->copy()->addDays($i)->toDateString();
            return ['date' => $d, 'total' => round((float) ($byDay[$d] ?? 0), 2)];
        });

        $soldItems = OrderItem::join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', self::SOLD)->where('orders.created_at', '>=', $from);

        $topProducts = (clone $soldItems)
            ->selectRaw('order_items.product_id, MAX(order_items.product_name) name, SUM(order_items.qty) qty, SUM(order_items.total) total')
            ->groupBy('order_items.product_id')->orderByDesc(DB::raw('SUM(order_items.qty)'))->take(5)->get();

        $byCategory = (clone $soldItems)
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->selectRaw('categories.name, MAX(categories.color) color, SUM(order_items.total) total')
            ->groupBy('categories.name')->orderByDesc(DB::raw('SUM(order_items.total)'))->get();

        $lowStock = ProductVariant::with('product:id,name,slug')
            ->whereHas('product', fn ($p) => $p->where('is_active', true))
            ->where('stock', '<=', 3)->orderBy('stock')->take(8)->get();

        return [
            'kpis' => [
                'sales' => round((float) $current->s, 2),
                'sales_prev' => round((float) $previous->s, 2),
                'orders' => (int) $current->c,
                'orders_prev' => (int) $previous->c,
                'avg_ticket' => $current->c ? round($current->s / $current->c, 2) : 0,
                'pending' => Order::where('status', 'pendiente')->count(),
                'to_ship' => Order::where('status', 'pagado')->count(),
                'customers_new' => User::where('role', 'cliente')->where('created_at', '>=', $from)->count(),
                'today' => round((float) $sold()->whereDate('created_at', Carbon::today())->sum('total'), 2),
            ],
            'series' => $series,
            'top_products' => $topProducts,
            'by_category' => $byCategory,
            'low_stock' => $lowStock,
            'recent_orders' => Order::latest('id')->take(6)->get(['id', 'customer_name', 'total', 'status', 'payment_method', 'created_at']),
        ];
    }
}
