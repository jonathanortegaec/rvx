<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Assign extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'route',
        'sequence',
        'address',
        'unit',
        'zip_code',
        'tracking_no',
        'status',
        'final_status',
        'complete_time',
        'weight',
        'weight_type',
        'courier_code',
        'fleet_name',
        'driver_name',
        'customer_account_id',
        'customer_account_code',
        'sync_time',
        'plan_delivery_date',
        'mis_sort_route',
        'mis_sort_driver',
        'mis_sort_driver_fleet',
        'mis_sort_time',
        'geo_location',
        'payment_types',
        'refine_status',
        'price',
        'same_address_deduction_zone',
        'route_name',
        'delivery_assign_date',
        'refine_address',
        'dsp_adjust',
        'same_address_price_adjust',
        'route_price_adjust',
        'final_price',
        'note',
        'confirm_rate',
        'delivery_id',
        'internal_status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'complete_time' => 'datetime',
            'sync_time' => 'datetime',
            'plan_delivery_date' => 'date:Y-m-d',
            'mis_sort_time' => 'datetime',
            'delivery_assign_date' => 'date:Y-m-d',
            'weight' => 'decimal:2',
            'price' => 'decimal:2',
            'dsp_adjust' => 'decimal:2',
            'same_address_price_adjust' => 'decimal:2',
            'route_price_adjust' => 'decimal:2',
            'final_price' => 'decimal:2',
            'confirm_rate' => 'decimal:2',
        ];
    }

    /**
     * Get the delivery user associated with the assign.
     */
    public function delivery()
    {
        return $this->belongsTo(User::class, 'delivery_id');
    }
}
