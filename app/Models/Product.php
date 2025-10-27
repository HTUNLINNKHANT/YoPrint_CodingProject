<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'unique_key',
        'product_title',
        'product_description',
        'style_number',
        'sanmar_mainframe_color',
        'size',
        'color_name',
        'piece_price',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'piece_price' => 'decimal:2',
    ];

    /**
     * Perform an upsert operation based on unique_key.
     *
     * @param array $values
     * @param array|string $uniqueBy
     * @param array|null $update
     * @return int
     */
    public static function upsertProducts(array $values, $uniqueBy = ['unique_key'], ?array $update = null): int
    {
        if ($update === null) {
            $update = [
                'product_title',
                'product_description',
                'style_number',
                'sanmar_mainframe_color',
                'size',
                'color_name',
                'piece_price',
            ];
        }

        return self::upsert($values, $uniqueBy, $update);
    }
}
