<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = [
        'user_id',
        'product_id',
        'quantity',
        'is_pc_build',
    ];

    protected function casts(): array
    {
        return [
            'quantity'    => 'integer',
            'is_pc_build' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Add or increment one or more product IDs in a user's shopping cart.
     *
     * @param  array<int, int|string>  $productIds
     */
    public static function addProductsForUser(int $userId, array $productIds, int $quantity = 1, bool $isPcBuild = false): int
    {
        $qty = max(1, min(20, $quantity));
        $added = 0;

        foreach (array_filter(array_map('intval', $productIds)) as $productId) {
            $item = static::firstOrNew([
                'user_id'    => $userId,
                'product_id' => $productId,
            ]);

            $item->quantity = min(20, ($item->exists ? $item->quantity : 0) + $qty);
            $item->is_pc_build = (bool) ($item->is_pc_build || $isPcBuild);
            $item->save();
            $added++;
        }

        return $added;
    }
}
