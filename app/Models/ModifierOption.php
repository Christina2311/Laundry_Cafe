<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModifierOption extends Model
{
    protected $primaryKey = 'modifier_option_id';

    public $timestamps = false;

    protected $fillable = [
        'modifier_group_id',
        'option_name',
        'additional_price',
    ];

    protected $casts = [
        'additional_price' => 'decimal:2',
    ];

    public function modifierGroup()
    {
        return $this->belongsTo(
            ModifierGroup::class,
            'modifier_group_id',
            'modifier_group_id'
        );
    }

    public function ingredients()
    {
        return $this->hasMany(
            ModifierOptionIngredient::class,
            'modifier_option_id',
            'modifier_option_id'
        );
    }

    public function orderDetailModifiers()
    {
        return $this->hasMany(
            OrderDetailModifier::class,
            'modifier_option_id',
            'modifier_option_id'
        );
    }
}
