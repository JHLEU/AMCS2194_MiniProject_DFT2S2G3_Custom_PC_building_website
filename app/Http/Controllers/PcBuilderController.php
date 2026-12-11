<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Services\CompatibilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PcBuilderController extends Controller
{
    public function __construct(
        protected CompatibilityService $compatibilityService
    ) {}

    public function index(Request $request): View
    {
        // 8 Core Hardware Slots for PC Building
        $slotCategories = [
            'CPU'         => ['name' => 'Processor (CPU)', 'icon' => '🔲', 'desc' => 'Core computing brain of your PC'],
            'Motherboard' => ['name' => 'Motherboard', 'icon' => '🔌', 'desc' => 'Main circuit board connecting all hardware'],
            'RAM'         => ['name' => 'Memory (RAM)', 'icon' => '⚡', 'desc' => 'High-speed system memory for multitasking'],
            'GPU'         => ['name' => 'Graphics Card (GPU)', 'icon' => '🎮', 'desc' => 'High-performance visual rendering engine'],
            'Storage'     => ['name' => 'Primary Storage (SSD)', 'icon' => '💾', 'desc' => 'Lightning fast NVMe M.2 Solid State Drive'],
            'PSU'         => ['name' => 'Power Supply Unit (PSU)', 'icon' => '🔋', 'desc' => 'Clean & reliable electrical power distribution'],
            'Cooling'     => ['name' => 'Thermal Cooling', 'icon' => '❄️', 'desc' => 'Liquid AIO or High-Performance Air Cooler'],
            'Case'        => ['name' => 'PC Chassis / Case', 'icon' => '🖥️', 'desc' => 'Tempered glass airflow tower enclosure'],
        ];

        // Fetch active products grouped by category
        $catalog = Product::orderBy('selling_price', 'asc')
            ->get()
            ->groupBy('category');

        // Preselected items from query (e.g. from Performance calculator or featured builds)
        $preselectedIds = [];
        if ($request->filled('cpu_id')) {
            $preselectedIds['CPU'] = (int) $request->input('cpu_id');
        }
        if ($request->filled('gpu_id')) {
            $preselectedIds['GPU'] = (int) $request->input('gpu_id');
        }
        if ($request->filled('ram_id')) {
            $preselectedIds['RAM'] = (int) $request->input('ram_id');
        }
        if ($request->filled('storage_id')) {
            $preselectedIds['Storage'] = (int) $request->input('storage_id');
        }
        if ($request->filled('motherboard_id')) {
            $preselectedIds['Motherboard'] = (int) $request->input('motherboard_id');
        }
        if ($request->filled('product_ids')) {
            $ids = is_array($request->input('product_ids'))
                ? $request->input('product_ids')
                : explode(',', (string) $request->input('product_ids'));

            $prods = Product::whereIn('id', $ids)->get();
            foreach ($prods as $p) {
                $cat = $p->category;
                if (isset($slotCategories[$cat])) {
                    $preselectedIds[$cat] = $p->id;
                }
            }
        }

        return view('builder.index', compact('slotCategories', 'catalog', 'preselectedIds'));
    }

    public function buildToCart(Request $request): RedirectResponse
    {
        $productIds = $request->input('product_ids', []);

        if (is_string($productIds)) {
            $productIds = explode(',', $productIds);
        }

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', (array) $productIds))));
        $validIds = empty($cleanIds) ? [] : Product::whereIn('id', $cleanIds)->pluck('id')->all();

        if (empty($validIds)) {
            return redirect()->route('builder.index')->with('error', 'Please select at least one component to proceed.');
        }

        CartItem::addProductsForUser(Auth::id(), $validIds, 1, true);

        return redirect()->route('cart.index')->with('success', 'Your custom build components have been added to your shopping cart.');
    }
}
