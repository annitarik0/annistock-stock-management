<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Notification;
use App\Models\Product;
use App\Services\StockService;
use App\Support\ImageUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public const FILTERS = ['available', 'low', 'out'];

    public function __construct(private StockService $stock)
    {
    }

    public function index(Request $request)
    {
        $filter = in_array($request->query('stock'), self::FILTERS, true) ? $request->query('stock') : null;
        $categoryId = $request->integer('category') ?: null;
        $term = trim((string) $request->query('q', ''));

        $products = Product::with('category')
            ->when($filter === 'available', fn ($q) => $q->available())
            ->when($filter === 'low', fn ($q) => $q->lowStock())
            ->when($filter === 'out', fn ($q) => $q->outOfStock())
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($term !== '', fn ($q) => $q->whereLike('name', '%' . addcslashes($term, '%_\\') . '%'))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
            'filter' => $filter,
            'categoryId' => $categoryId,
            'term' => $term,
            'counts' => [
                'all' => Product::count(),
                'low' => Product::lowStock()->count(),
                'out' => Product::outOfStock()->count(),
            ],
        ]);
    }

    /** Old URL kept for bookmarks: /products/filter/{low_stock|out_of_stock|all}. */
    public function filterByStock(string $status)
    {
        $map = ['low_stock' => 'low', 'out_of_stock' => 'out', 'available' => 'available'];

        return redirect()->route('products.index', array_filter(['stock' => $map[$status] ?? null]));
    }

    public function create()
    {
        return view('products.form', [
            'product' => new Product(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['quantity'] = (int) $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:'.Product::MAX_QUANTITY]])['quantity'];

        if ($request->hasFile('image')) {
            $data['image'] = ImageUpload::store($request->file('image'), 'product_images');
        }

        $product = DB::transaction(function () use ($data, $request) {
            $product = Product::create($data);
            $this->stock->recordOpening($product, $request->user());

            return $product;
        });

        Notification::log('Product added', sprintf('"%s" added with %d units', $product->name, $product->quantity), 'success', route('products.show', $product, false));

        return redirect()->route('products.show', $product)->with('success', 'Product created.');
    }

    public function show(Request $request, Product $product)
    {
        $product->load('category');

        $movements = $request->user()->isAdmin()
            ? $product->movements()->with(['user', 'order'])->paginate(10)
            : null;

        return view('products.show', compact('product', 'movements'));
    }

    public function edit(Product $product)
    {
        return view('products.form', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    /** Quantity is not edited here: stock changes go through the stock form so they are recorded. */
    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);

        if ($request->hasFile('image')) {
            $this->deleteImage($product);
            $data['image'] = ImageUpload::store($request->file('image'), 'product_images');
        }

        $product->update($data);

        Notification::log('Product updated', sprintf('"%s" was updated', $product->name), 'info', route('products.show', $product, false));

        return redirect()->route('products.show', $product)->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        if ($product->orderItems()->exists()) {
            return back()->with('error', 'This product appears in orders and cannot be deleted. Set its stock to 0 instead.');
        }

        $name = $product->name;
        $this->deleteImage($product);
        $product->delete();

        Notification::log('Product deleted', sprintf('"%s" was removed from the catalog', $name), 'danger');

        return redirect()->route('products.index')->with('success', 'Product deleted.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('products', 'name')->ignore($product?->id)],
            'price' => ['required', 'numeric', 'min:0', 'max:'.Product::MAX_PRICE],
            'min_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', ...ImageUpload::RULES],
        ]);
    }

    private function deleteImage(Product $product): void
    {
        if ($product->image && str_starts_with($product->image, 'storage/')) {
            ImageUpload::delete($product->image);
        }
    }
}
