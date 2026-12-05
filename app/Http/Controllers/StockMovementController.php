<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Illuminate\Validation\Rule;

class StockMovementController extends Controller
{
    public function __construct(private StockService $stock)
    {
    }

    /** Full movement journal, newest first. */
    public function index(Request $request)
    {
        $type = in_array($request->query('type'), StockMovement::TYPES, true) ? $request->query('type') : null;

        $movements = StockMovement::with(['product', 'user', 'order'])
            ->when($type, fn ($q) => $q->where('type', $type))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('stock.index', compact('movements', 'type'));
    }

    public function create(Product $product)
    {
        return view('stock.create', ['product' => $product->load('category')]);
    }

    /** Restock (goods in) or set the counted quantity (adjust). */
    public function store(Request $request, Product $product)
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(['in', 'adjust'])],
            'quantity' => ['required', 'integer', $request->input('mode') === 'in' ? 'min:1' : 'min:0', 'max:'.Product::MAX_QUANTITY],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $before = $product->quantity;

        try {
            $product = $data['mode'] === 'in'
                ? $this->stock->restock($product, (int) $data['quantity'], $request->user(), $data['reason'] ?? null)
                : $this->stock->adjustTo($product, (int) $data['quantity'], $request->user(), $data['reason'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['quantity' => $e->getMessage()])->withInput();
        }

        Notification::log(
            $data['mode'] === 'in' ? 'Stock received' : 'Stock adjusted',
            sprintf('"%s": %d → %d units', $product->name, $before, $product->quantity),
            'info',
            route('products.show', $product, false)
        );

        return redirect()->route('products.show', $product)->with('success', 'Stock updated.');
    }
}
