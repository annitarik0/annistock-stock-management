<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $ordersQuery = Order::query()->when(! $isAdmin, fn ($q) => $q->where('user_id', $user->id));

        $kpis = [
            'stock_value' => (float) Product::sum(DB::raw('quantity * price')),
            'units' => (int) Product::sum('quantity'),
            'products' => Product::count(),
            'low_stock' => Product::lowStock()->count(),
            'out_of_stock' => Product::outOfStock()->count(),
            'orders' => (clone $ordersQuery)->count(),
            'pending' => (clone $ordersQuery)->whereIn('status', [Order::PENDING, Order::PROCESSING])->count(),
            'revenue' => (float) (clone $ordersQuery)->where('status', Order::COMPLETED)->sum('total_amount'),
        ];

        $months = $this->monthlySeries($ordersQuery);

        $byCategory = Category::withSum('products as units', 'quantity')
            ->orderByDesc('units')
            ->get()
            ->filter(fn ($c) => $c->units > 0)
            ->take(6)
            ->values();

        $statusCounts = (clone $ordersQuery)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $health = [
            'healthy' => max(0, $kpis['products'] - $kpis['low_stock'] - $kpis['out_of_stock']),
            'low' => $kpis['low_stock'],
            'out' => $kpis['out_of_stock'],
        ];

        return view('dashboard', [
            'kpis' => $kpis,
            'health' => $health,
            'topProducts' => Product::with('category')
                ->where('quantity', '>', 0)
                ->orderByRaw('quantity * price desc')
                ->take(6)
                ->get(),
            'months' => $months,
            'byCategory' => $byCategory,
            'statusCounts' => $statusCounts,
            'lowStock' => Product::with('category')
                ->where(fn ($q) => $q->lowStock()->orWhere(fn ($q) => $q->outOfStock()))
                ->orderBy('quantity')
                ->take(6)
                ->get(),
            'recentOrders' => (clone $ordersQuery)->with('user')->latest()->take(5)->get(),
            'movements' => $isAdmin
                ? StockMovement::with(['product', 'user'])->latest('id')->take(6)->get()
                : collect(),
        ]);
    }

    /**
     * Orders and completed revenue for the last six months, grouped in PHP so it
     * works the same on SQLite and MySQL.
     */
    private function monthlySeries($ordersQuery): array
    {
        $start = CarbonImmutable::now()->startOfMonth()->subMonths(5);

        $orders = (clone $ordersQuery)
            ->where('created_at', '>=', $start)
            ->get(['created_at', 'status', 'total_amount']);

        $series = [];
        for ($i = 0; $i < 6; $i++) {
            $month = $start->addMonths($i);
            $inMonth = $orders->filter(fn ($o) => $o->created_at->format('Y-m') === $month->format('Y-m'));
            $series[] = [
                'label' => $month->format('M'),
                'orders' => $inMonth->count(),
                'revenue' => round((float) $inMonth->where('status', Order::COMPLETED)->sum('total_amount'), 2),
            ];
        }

        return $series;
    }
}
