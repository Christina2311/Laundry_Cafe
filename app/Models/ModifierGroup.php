<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModifierGroup extends Model
{
    protected $primaryKey = 'modifier_group_id';

    public $timestamps = false;

    protected $fillable = [
        'item_id',
        'group_name',
        'is_required',
    ];

    protected $casts = [
        'is_required' => 'boolean',
    ];

    public function sellableItem()
    {
        return $this->belongsTo(
            SellableItem::class,
            'item_id',
            'item_id'
        );
    }

    public function options()
    {
        return $this->hasMany(
            ModifierOption::class,
            'modifier_group_id',
            'modifier_group_id'
        );
    }
}
