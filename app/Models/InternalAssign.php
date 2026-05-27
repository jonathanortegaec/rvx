<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class InternalAssign extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'plan_delivery_date',
        'route',
        'sequences',
        'missing_packages',
        'missed_packages',
        'refund_sequences',
        'driver_name',
        'status',
        'notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'plan_delivery_date' => 'date',
    ];

    /**
     * Get the user (driver) associated with this assignment.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Package types and quantities for this internal assign.
     */
    public function packageTypes(): BelongsToMany
    {
        return $this->belongsToMany(Catalog::class, 'internal_assign_package_type', 'internal_assign_id', 'catalog_id')
            ->withPivot('quantity','price')
            ->withTimestamps();
    }
}
