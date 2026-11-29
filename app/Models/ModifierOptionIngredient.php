<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModifierOptionIngredient extends Model
{
    protected $primaryKey = 'modifier_ingredient_id';

    public $timestamps = false;

    protected $fillable = [
        'modifier_option_id',
        'inventory_item_id',
        'quantity_required',
        'unit_id',
    ];

    protected $casts = [
        'quantity_required' => 'decimal:4',
    ];

    public function modifierOption()
    {
        return $this->belongsTo(
            ModifierOption::class,
            'modifier_option_id',
            'modifier_option_id'
        );
    }

    public function inventoryItem()
    {
        return $this->belongsTo(
            InventoryItem::class,
            'inventory_item_id',
            'inventory_item_id'
        );
    }

    public function unit()
    {
        return $this->belongsTo(
            MeasurementUnit::class,
            'unit_id',
            'unit_id'
        );
    }
}
