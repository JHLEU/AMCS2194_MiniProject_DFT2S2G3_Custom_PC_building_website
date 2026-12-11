<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        $cartItems = Auth::user()
            ->cartItems()
            ->with('product')
            ->orderBy('id')
            ->get()
            ->filter(fn (CartItem $item) => $item->product !== null)
            ->values();

        $totalQuantity = $cartItems->sum('quantity');
        $subtotal = $cartItems->sum(fn (CartItem $item) => (float) $item->product->selling_price * $item->quantity);
        $requiresAssembly = $cartItems->contains(fn (CartItem $item) => (bool) $item->is_pc_build);

        return view('cart.index', compact('cartItems', 'totalQuantity', 'subtotal', 'requiresAssembly'));
    }

    public function add(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'product_id'    => ['nullable', 'integer', 'exists:products,id'],
            'quantity'      => ['nullable', 'integer', 'min:1', 'max:20'],
            'product_ids'   => ['nullable', 'array', 'min:1'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'is_pc_build'   => ['nullable', 'boolean'],
        ]);

        $ids = ! empty($validated['product_ids'])
            ? $validated['product_ids']
            : (isset($validated['product_id']) ? [$validated['product_id']] : []);

        if (empty($ids)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Select at least one component to add to cart.'], 422);
            }

            return back()->with('error', 'Select at least one component to add to cart.');
        }

        $qty = (int) ($validated['quantity'] ?? 1);
        $isPcBuild = $request->boolean('is_pc_build');
        CartItem::addProductsForUser(Auth::id(), $ids, $qty, $isPcBuild);

        if ($request->expectsJson()) {
            $count = Auth::user()->cartItems()->sum('quantity');

            return response()->json([
                'success'    => true,
                'cart_count' => $count,
                'cart_url'   => route('cart.index'),
                'message'    => 'Added to your shopping cart.',
            ]);
        }

        return redirect()->route('cart.index')->with('success', 'Added to your shopping cart.');
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        abort_unless($cartItem->user_id === Auth::id(), 403);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $cartItem->update([
            'quantity' => (int) $validated['quantity'],
        ]);

        return redirect()->route('cart.index')->with('success', 'Cart quantity updated.');
    }

    public function remove(CartItem $cartItem): RedirectResponse
    {
        abort_unless($cartItem->user_id === Auth::id(), 403);

        $cartItem->delete();

        return redirect()->route('cart.index')->with('success', 'Item removed from your cart.');
    }

    public function clear(): RedirectResponse
    {
        Auth::user()->cartItems()->delete();

        return redirect()->route('cart.index')->with('success', 'Shopping cart cleared.');
    }
}
