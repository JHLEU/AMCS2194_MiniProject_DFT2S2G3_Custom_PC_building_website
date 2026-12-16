<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SerialNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class BudgetBuildRecommender
{
    private const MAX_CANDIDATES = 50;

    public function __construct(private CompatibilityService $compatibility) {}

    public function recommend(float $budget, string $priority = 'balanced'): string
    {
        if (! is_finite($budget) || $budget <= 0 || $budget > 50000) {
            return 'Please provide a budget greater than RM 0 and no more than RM 50,000.';
        }

        $inventory = Product::query()
            ->withCount(['serialNumbers as in_stock_count' => fn (Builder $query) =>
                $query->where('status', SerialNumber::STATUS_IN_STOCK)])
            ->where('selling_price', '>', 0)
            ->get()
            ->groupBy(fn (Product $product) => strtoupper(trim((string) $product->category)));

        $cpus = $this->rankByPerformance($inventory->get('CPU', collect()), 'CPU');
        $gpus = $this->rankByPerformance($inventory->get('GPU', collect()), 'GPU');
        $motherboards = $this->cheapestCandidates($inventory->get('MOTHERBOARD', collect()));
        $rams = $this->cheapestCandidates($inventory->get('RAM', collect()));
        $storage = $this->cheapestCandidates($inventory->get('STORAGE', collect()))->first();
        $psus = $this->cheapestCandidates($inventory->get('PSU', collect()));
        $cooling = $this->cheapestCandidates($inventory->get('COOLING', collect()))->first();
        $cases = $this->cheapestCandidates($inventory->get('CASE', collect()))->first();

        if ($cpus->isEmpty() || $gpus->isEmpty() || $motherboards->isEmpty() || $rams->isEmpty()
            || ! $storage || $psus->isEmpty() || ! $cooling || ! $cases) {
            return 'I cannot find a catalog product for every required PC component.';
        }

        $weights = match (strtolower($priority)) {
            'gaming' => ['CPU' => 0.25, 'GPU' => 0.60, 'RAM' => 0.075, 'STORAGE' => 0.075],
            'productivity' => ['CPU' => 0.55, 'GPU' => 0.25, 'RAM' => 0.10, 'STORAGE' => 0.10],
            default => ['CPU' => 0.40, 'GPU' => 0.40, 'RAM' => 0.10, 'STORAGE' => 0.10],
        };

        $bestBuild = null;
        $bestScore = -1.0;

        foreach ($cpus as $cpu) {
            $socket = $this->normalizeToken($cpu->socket_type);
            $ramType = $this->normalizeToken($cpu->ram_type);
            if (! $socket || ! $ramType) {
                continue;
            }

            $motherboard = $motherboards->first(fn (Product $candidate) =>
                $this->normalizeToken($candidate->socket_type) === $socket
                && $this->normalizeToken($candidate->ram_type) === $ramType
            );
            $ram = $rams->first(fn (Product $candidate) =>
                $this->normalizeToken($candidate->ram_type) === $ramType
            );
            if (! $motherboard || ! $ram) {
                continue;
            }

            foreach ($gpus as $gpu) {
                $partsWithoutPsu = [$cpu, $motherboard, $ram, $gpu, $storage, $cooling, $cases];
                $estimatedSystemWattage = CompatibilityService::BASE_SYSTEM_WATTAGE;
                foreach ($partsWithoutPsu as $part) {
                    $estimatedSystemWattage += max(0, (int) $part->tdp_wattage);
                }

                $requiredPsuWattage = $this->compatibility->calculateRecommendedPsuWattage($estimatedSystemWattage);
                $psu = $psus->first(fn (Product $candidate) =>
                    $this->compatibility->extractPsuCapacityWatts($candidate) >= $requiredPsuWattage
                );
                if (! $psu) {
                    continue;
                }

                $parts = [...$partsWithoutPsu, $psu];
                $total = array_sum(array_map(
                    fn (Product $part) => (float) $part->selling_price,
                    $parts
                ));
                if ($total > $budget) {
                    continue;
                }

                $evaluation = $this->compatibility->evaluateBuild($parts);
                if (! $evaluation['compatible']) {
                    continue;
                }

                $score = 0.0;
                foreach ($weights as $category => $weight) {
                    $product = match ($category) {
                        'CPU' => $cpu,
                        'GPU' => $gpu,
                        'RAM' => $ram,
                        'STORAGE' => $storage,
                    };
                    $score += $this->compatibility->estimatePerformanceScore($product, $category) * $weight;
                }

                if ($score > $bestScore || ($score === $bestScore && $total < ($bestBuild['total'] ?? INF))) {
                    $bestScore = $score;
                    $bestBuild = [
                        'parts' => $parts,
                        'total' => $total,
                        'required_psu_wattage' => $requiredPsuWattage,
                        'priority' => strtolower($priority),
                    ];
                }
            }
        }

        if (! $bestBuild) {
            return sprintf(
                'I could not find a complete compatible catalog build within RM %s. Try a higher budget or a different priority.',
                number_format($budget, 2)
            );
        }

        $lines = array_map(
            function (Product $part): string {
                $stock = (int) $part->in_stock_count;
                $availability = $stock > 0 ? "{$stock} in stock" : 'OUT OF STOCK';

                return sprintf(
                    '- %s: %s — RM %s (%s)',
                    $part->category,
                    $part->name,
                    number_format((float) $part->selling_price, 2),
                    $availability
                );
            },
            $bestBuild['parts']
        );
        $remaining = $budget - $bestBuild['total'];
        $outOfStockCount = collect($bestBuild['parts'])
            ->filter(fn (Product $part) => (int) $part->in_stock_count === 0)
            ->count();

        return implode("\n", [
            sprintf(
                '%s PC build from the current GOPC catalog (budget: RM %s):',
                ucfirst($bestBuild['priority']),
                number_format($budget, 2)
            ),
            ...$lines,
            sprintf('Total: RM %s', number_format($bestBuild['total'], 2)),
            sprintf('Remaining budget: RM %s', number_format($remaining, 2)),
            sprintf('Availability: %d of %d components are currently out of stock.', $outOfStockCount, count($bestBuild['parts'])),
            sprintf(
                'Compatibility checked: CPU/motherboard socket, memory type, and at least %dW recommended PSU capacity.',
                $bestBuild['required_psu_wattage']
            ),
            'Case clearance is not verified because case dimensions are not recorded in the catalog.',
        ]);
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return Collection<int, Product>
     */
    private function rankByPerformance(Collection $products, string $category): Collection
    {
        return $products->sort(function (Product $left, Product $right) use ($category): int {
            $scoreOrder = $this->compatibility->estimatePerformanceScore($right, $category)
                <=> $this->compatibility->estimatePerformanceScore($left, $category);

            return $scoreOrder !== 0
                ? $scoreOrder
                : ((float) $left->selling_price <=> (float) $right->selling_price);
        })->take(self::MAX_CANDIDATES)->values();
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return Collection<int, Product>
     */
    private function cheapestCandidates(Collection $products): Collection
    {
        return $products->sortBy(fn (Product $product) => (float) $product->selling_price)
            ->take(self::MAX_CANDIDATES)
            ->values();
    }

    private function normalizeToken(?string $value): ?string
    {
        $token = strtoupper(trim((string) $value));

        return $token !== '' ? $token : null;
    }
}
