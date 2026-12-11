<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\SerialNumber;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $selectedCategory = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('search', ''));
        $sort = trim((string) $request->query('sort', 'featured'));

        $query = Product::withStockCounts();

        if ($selectedCategory !== '') {
            $query->where('category', $selectedCategory);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('specs', 'like', "%{$search}%")
                    ->orWhere('socket_type', 'like', "%{$search}%")
                    ->orWhere('ram_type', 'like', "%{$search}%");
            });
        }

        match ($sort) {
            'price_asc'  => $query->orderBy('selling_price', 'asc'),
            'price_desc' => $query->orderBy('selling_price', 'desc'),
            'rating'     => $query->orderBy('performance_score', 'desc')->orderBy('selling_price', 'desc'),
            default      => $query->orderBy('category')->orderBy('selling_price', 'asc'),
        };

        $products = $query->get();
        $categories = Category::withCount('products')->orderBy('id')->get();

        return view('catalog.index', compact(
            'products',
            'categories',
            'selectedCategory',
            'search',
            'sort'
        ));
    }

    public function show(Product $product): View
    {
        $product->loadCount([
            'serialNumbers as in_stock_count' => fn ($q) => $q->where('status', SerialNumber::STATUS_IN_STOCK),
        ]);

        $relatedProducts = Product::withStockCounts()
            ->where('category', $product->category)
            ->where('id', '!=', $product->id)
            ->orderBy('selling_price', 'asc')
            ->limit(4)
            ->get();

        return view('catalog.show', compact('product', 'relatedProducts'));
    }
}
