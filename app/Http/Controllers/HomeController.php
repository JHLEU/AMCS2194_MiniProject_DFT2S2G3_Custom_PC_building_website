<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount('products')->orderBy('id')->get();
        $productsByName = Product::all()->keyBy('name');

        $prebuildCategories = [
            'Gaming',
            'Local LLM build',
            'Video editing',
            'Promotion build',
        ];

        $prebuildBlueprints = [
            [
                'id'         => 'gaming-esports',
                'category'   => 'Gaming',
                'title'      => 'Esports Champion Build',
                'specs_short'=> 'Ryzen 7 7800X3D • RTX 4070 Super 12GB • 32GB DDR5 • 1TB NVMe',
                'target_fps' => '240+ FPS 1080p/1440p Competitive Gaming',
                'parts'      => [
                    'AMD Ryzen 7 7800X3D',
                    'NVIDIA GeForce RTX 4070 Super 12GB',
                    'ASUS ROG STRIX B650-A GAMING WIFI',
                    'Corsair Vengeance RGB 32GB (2x16GB)',
                    'Kingston KC3000 1TB NVMe M.2 SSD',
                    'Corsair RM850x 850W Fully Modular',
                    'DeepCool LT720 360mm AIO Liquid Cooler',
                    'NZXT H6 Flow RGB Dual-Chamber Case',
                ],
            ],
            [
                'id'         => 'local-llm-workstation',
                'category'   => 'Local LLM build',
                'title'      => 'Local LLM 24GB Inference Rig',
                'specs_short'=> 'Ryzen 9 7950X3D • RTX 4090 24GB VRAM • 32GB DDR5 • 2TB Gen4 NVMe',
                'target_fps' => '70B Quantized / 32B Local LLM Inference & Ollama',
                'parts'      => [
                    'AMD Ryzen 9 7950X3D',
                    'ASUS ROG Strix GeForce RTX 4090 24GB',
                    'ASUS TUF GAMING X670E-PLUS WIFI',
                    'G.SKILL Trident Z5 RGB 32GB (2x16GB)',
                    'Samsung 990 PRO 2TB NVMe SSD',
                    'Seasonic FOCUS GX-1000 1000W 80+ Gold',
                    'ARCTIC Liquid Freezer III 360 A-RGB',
                    'Lian Li O11 Dynamic EVO Mid-Tower',
                ],
            ],
            [
                'id'         => 'video-editing-studio',
                'category'   => 'Video editing',
                'title'      => 'Studio Pro Video Editing Rig',
                'specs_short'=> 'Core i7-14700K • RTX 4070 Super • 32GB DDR5 • 2TB High-Speed NVMe',
                'target_fps' => '4K/8K Premiere Pro, DaVinci Resolve & Blender',
                'parts'      => [
                    'Intel Core i7-14700K',
                    'NVIDIA GeForce RTX 4070 Super 12GB',
                    'ASUS ROG STRIX Z790-A GAMING WIFI',
                    'G.SKILL Trident Z5 RGB 32GB (2x16GB)',
                    'WD_BLACK SN850X 2TB NVMe M.2 SSD',
                    'Corsair RM850x 850W Fully Modular',
                    'DeepCool LT720 360mm AIO Liquid Cooler',
                    'Lian Li O11 Dynamic EVO Mid-Tower',
                ],
            ],
            [
                'id'         => 'promotion-value-build',
                'category'   => 'Promotion build',
                'title'      => 'Starter Value Promotion Build',
                'specs_short'=> 'Ryzen 5 5600X • RTX 4060 Ti 8GB • 16GB DDR4 • 1TB NVMe SSD',
                'target_fps' => 'Best RM Value for 1080p High & Everyday Workloads',
                'parts'      => [
                    'AMD Ryzen 5 5600X',
                    'MSI Gaming X Slim RTX 4060 Ti 8GB',
                    'MSI B550M PRO-VDH WIFI',
                    'Kingston Fury Beast 16GB (2x8GB) DDR4',
                    'Kingston KC3000 1TB NVMe M.2 SSD',
                    'Corsair CV550 550W 80+ Bronze PSU',
                    'NZXT H6 Flow RGB Dual-Chamber Case',
                ],
            ],
        ];

        $featuredBuilds = collect($prebuildBlueprints)->map(function (array $blueprint) use ($productsByName): array {
            $matchedProducts = collect($blueprint['parts'])
                ->map(fn (string $name) => $productsByName->get($name))
                ->filter()
                ->values();

            return [
                'id'          => $blueprint['id'],
                'category'    => $blueprint['category'],
                'title'       => $blueprint['title'],
                'specs_short' => $blueprint['specs_short'],
                'target_fps'  => $blueprint['target_fps'],
                'price'       => (float) $matchedProducts->sum('selling_price'),
                'components'  => $matchedProducts->pluck('id')->all(),
            ];
        })->all();

        $servicesProvided = [
            [
                'title' => '24h thermal stress test',
                'tag'   => 'Burn-in verification',
                'desc'  => 'Every assembled PC completes a 24-hour CPU, GPU, and memory thermal stability run before dispatch.',
            ],
            [
                'title' => 'Expert cable management',
                'tag'   => 'Clean airflow routing',
                'desc'  => 'Dedicated rear-channel routing, strain-relieved GPU power leads, and unobstructed front-to-back airflow.',
            ],
            [
                'title' => 'Warranty',
                'tag'   => '2-year coverage',
                'desc'  => 'Serialized part tracking with 2-year assembly & diagnostic coverage plus direct RMA ticket support.',
            ],
        ];

        return view('home', compact(
            'categories',
            'prebuildCategories',
            'featuredBuilds',
            'servicesProvided'
        ));
    }
}
