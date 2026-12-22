<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CartController extends Controller
{
    public function __construct(private readonly PricingService $pricing) {}

    public function show(Request $request): JsonResponse
    {
        return $this->payload($this->resolve($request));
    }

    public function add(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'variant_id' => 'nullable|exists:product_variants,id',
            'qty' => 'integer|min:1|max:10',
            'options' => 'nullable|array',
        ]);

        $cart = $this->resolve($request);
        $product = Product::findOrFail($data['product_id']);

        $variant = ! empty($data['variant_id'])
            ? ProductVariant::where('product_id', $product->id)->findOrFail($data['variant_id'])
            : null;

        // Lab-grown and natural are separate products: one can never be ordered as the other.
        if ($variant && in_array($product->diamond_type, ['lab_grown', 'natural'], true)
            && $variant->diamond_type !== $product->diamond_type) {
            return response()->json(['message' => 'That diamond option is not available for this piece.'], 422);
        }

        // One pricing path for the product page, cart and checkout.
        $price = $this->pricing->unitPrice($product, $variant);
        if ($price === null) {
            return response()->json(['message' => 'This piece is priced on request. Please enquire and we will send a quote.'], 422);
        }

        $existing = $cart->items()
            ->where('product_id', $product->id)
            ->where('product_variant_id', $data['variant_id'] ?? null)
            ->first();

        if ($existing) {
            $existing->update(['qty' => min(10, $existing->qty + ($data['qty'] ?? 1))]);
        } else {
            $cart->items()->create([
                'product_id' => $product->id,
                'product_variant_id' => $data['variant_id'] ?? null,
                'qty' => $data['qty'] ?? 1,
                'unit_price' => $price,
                'options' => $data['options'] ?? null,
            ]);
        }

        return $this->payload($cart->fresh());
    }

    public function update(Request $request, int $itemId): JsonResponse
    {
        $data = $request->validate(['qty' => 'required|integer|min:0|max:10']);
        $cart = $this->resolve($request);
        $item = $cart->items()->findOrFail($itemId);

        $data['qty'] === 0 ? $item->delete() : $item->update(['qty' => $data['qty']]);

        return $this->payload($cart->fresh());
    }

    public function remove(Request $request, int $itemId): JsonResponse
    {
        $cart = $this->resolve($request);
        $cart->items()->findOrFail($itemId)->delete();

        return $this->payload($cart->fresh());
    }

    private function resolve(Request $request): Cart
    {
        $token = $request->session()->get('cart_token');
        $cart = $token ? Cart::where('session_token', $token)->first() : null;

        if (! $cart) {
            $cart = Cart::create(['session_token' => Str::random(40)]);
            $request->session()->put('cart_token', $cart->session_token);
        }

        return $cart;
    }

    private function payload(Cart $cart): JsonResponse
    {
        $cart->load('items.product.images', 'items.variant');

        // With the engine on, prices follow the day's rate, so every cart view
        // recalculates. A changed price is saved and flagged, so the customer
        // sees the new price before checkout rather than at it.
        $changes = $this->pricing->enabled() ? $this->pricing->repriceCart($cart) : [];

        $items = $cart->items->map(fn ($i) => [
            'price_changed' => $changes[$i->id] ?? null,
            'on_request' => isset($changes[$i->id]) && $changes[$i->id]['new'] === null,
            'id' => $i->id,
            'product_id' => $i->product_id,
            'name' => $i->product->name,
            'slug' => $i->product->slug,
            'image' => $i->product->displayImage(),
            'qty' => $i->qty,
            'unit_price' => $i->unit_price,
            'options' => $i->options,
            'line_total' => round($i->unit_price * $i->qty, 2),
        ]);

        $subtotal = round($items->sum('line_total'), 2);
        // Indicative domestic figure — checkout recomputes by delivery country
        // (exports are zero-rated GST but pay international shipping).
        $tax = round($subtotal * (float) config('clavira.gst_rate', 0.03), 2);

        return response()->json([
            'items' => $items,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'shipping' => 0,
            'total' => round($subtotal + $tax, 2),
            'currency' => $cart->currency,
            'prices_changed' => count($changes) > 0,
        ]);
    }
}
