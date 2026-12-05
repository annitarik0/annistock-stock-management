<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Every change to a product's quantity goes through this class, so each one
 * is atomic and leaves a row in stock_movements.
 */
class StockService
{
    /**
     * Create an order and take its items out of stock.
     *
     * @param  array<int|string, int>  $lines  product id => quantity
     *
     * @throws InsufficientStockException
     */
    public function placeOrder(User $user, array $lines, ?string $name = null, ?string $notes = null): Order
    {
        $lines = $this->mergeLines($lines);

        return DB::transaction(function () use ($user, $lines, $name, $notes) {
            $order = Order::create([
                'user_id' => $user->id,
                'name' => $name,
                'notes' => $notes,
                'status' => Order::PENDING,
                'total_amount' => 0,
            ]);

            $total = 0;

            // Lock rows in a fixed order to avoid deadlocks between two orders.
            ksort($lines);

            foreach ($lines as $productId => $quantity) {
                $product = Product::lockForUpdate()->findOrFail($productId);

                // Atomic conditional decrement: only succeeds if enough units are left,
                // even if another request changed the row since we read it.
                $updated = Product::whereKey($product->id)
                    ->where('quantity', '>=', $quantity)
                    ->decrement('quantity', $quantity);

                if ($updated === 0) {
                    throw InsufficientStockException::for($product->name, (int) $product->fresh()->quantity);
                }

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'price' => $product->price,
                ]);

                $this->record($product->fresh(), StockMovement::TYPE_OUT, -$quantity, $user, $order, 'Order placed');

                $total += $product->price * $quantity;
            }

            $order->update(['total_amount' => $total]);

            return $order;
        });
    }

    /**
     * Move an order to a new status. Cancelling returns the items to stock, once.
     *
     * @throws InvalidStatusTransitionException
     */
    public function changeStatus(Order $order, string $status, User $by): Order
    {
        return DB::transaction(function () use ($order, $status, $by) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if (! $order->canTransitionTo($status)) {
                throw InvalidStatusTransitionException::between($order->status, $status);
            }

            if ($status === Order::CANCELLED) {
                $this->returnItems($order, $by, 'Order cancelled');
            }

            $order->update(['status' => $status]);

            return $order;
        });
    }

    /**
     * Delete an order. Items go back to stock only if the order still holds them
     * (pending or processing). A completed sale stays out of stock.
     */
    public function deleteOrder(Order $order, User $by): void
    {
        DB::transaction(function () use ($order, $by) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if ($order->holdsStock()) {
                $this->returnItems($order, $by, 'Order deleted');
            }

            $order->items()->delete();
            $order->delete();
        });
    }

    /** Receive goods into stock. */
    public function restock(Product $product, int $quantity, User $by, ?string $reason = null): Product
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Restock quantity must be at least 1.');
        }

        return DB::transaction(function () use ($product, $quantity, $by, $reason) {
            // Conditional increment: refuses to go past the ceiling, even under concurrency.
            $updated = Product::whereKey($product->id)
                ->where('quantity', '<=', Product::MAX_QUANTITY - $quantity)
                ->increment('quantity', $quantity);

            if ($updated === 0) {
                throw new InvalidArgumentException(sprintf('Stock cannot go above %s units.', number_format(Product::MAX_QUANTITY)));
            }

            $product = $product->fresh();
            $this->record($product, StockMovement::TYPE_IN, $quantity, $by, null, $reason ?: 'Restock');

            return $product;
        });
    }

    /** Set the counted quantity (stocktake, damage, loss). */
    public function adjustTo(Product $product, int $newQuantity, User $by, ?string $reason = null): Product
    {
        if ($newQuantity < 0) {
            throw new InvalidArgumentException('Stock cannot be negative.');
        }

        if ($newQuantity > Product::MAX_QUANTITY) {
            throw new InvalidArgumentException(sprintf('Stock cannot go above %s units.', number_format(Product::MAX_QUANTITY)));
        }

        return DB::transaction(function () use ($product, $newQuantity, $by, $reason) {
            $product = Product::lockForUpdate()->findOrFail($product->id);
            $delta = $newQuantity - $product->quantity;

            if ($delta === 0) {
                return $product;
            }

            $product->update(['quantity' => $newQuantity]);
            $this->record($product, StockMovement::TYPE_ADJUST, $delta, $by, null, $reason ?: 'Manual adjustment');

            return $product;
        });
    }

    /** Opening balance for a newly created product. */
    public function recordOpening(Product $product, User $by): void
    {
        if ($product->quantity > 0) {
            $this->record($product, StockMovement::TYPE_IN, $product->quantity, $by, null, 'Opening stock');
        }
    }

    private function returnItems(Order $order, User $by, string $reason): void
    {
        foreach ($order->items()->get() as $item) {
            $product = Product::lockForUpdate()->find($item->product_id);

            if (! $product) {
                continue;
            }

            Product::whereKey($product->id)->increment('quantity', $item->quantity);
            $this->record($product->fresh(), StockMovement::TYPE_IN, $item->quantity, $by, $order, $reason);
        }
    }

    private function record(Product $product, string $type, int $quantity, ?User $by, ?Order $order, string $reason): StockMovement
    {
        return StockMovement::create([
            'product_id' => $product->id,
            'user_id' => $by?->id,
            'order_id' => $order?->id,
            'type' => $type,
            'quantity' => $quantity,
            'stock_after' => $product->quantity,
            'reason' => $reason,
        ]);
    }

    /**
     * @param  array<int|string, int>  $lines
     * @return array<int, int>
     */
    private function mergeLines(array $lines): array
    {
        $merged = [];
        foreach ($lines as $productId => $quantity) {
            $quantity = (int) $quantity;
            if ($quantity < 1) {
                throw new InvalidArgumentException('Each quantity must be at least 1.');
            }
            $merged[(int) $productId] = ($merged[(int) $productId] ?? 0) + $quantity;
        }

        if ($merged === []) {
            throw new InvalidArgumentException('An order needs at least one product.');
        }

        return $merged;
    }
}
