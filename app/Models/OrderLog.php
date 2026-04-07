<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'action',
        'snapshot',
        'notes',
        'admin_id',
        'is_analytics_eligible',
    ];

    protected $casts = [
        'snapshot'              => 'array',
        'is_analytics_eligible' => 'boolean',
        'created_at'            => 'datetime',
    ];

    // -------------------------------------------------------
    // Boot
    // -------------------------------------------------------
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $model) {
            $model->created_at = now();
        });
    }

    // -------------------------------------------------------
    // Relationships
    // -------------------------------------------------------

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    // -------------------------------------------------------
    // Scopes
    // -------------------------------------------------------

    /** Hanya log yang eligible untuk dataset Apriori */
    public function scopeAnalyticsEligible($query)
    {
        return $query->where('is_analytics_eligible', true);
    }

    public function scopeConfirmedOnly($query)
    {
        return $query->where('action', 'confirmed');
    }

    // -------------------------------------------------------
    // Helpers
    // -------------------------------------------------------

    /**
     * Ambil list nama menu dari snapshot.
     * Digunakan oleh AprioriService untuk membangun itemset.
     *
     * @return array<string>
     */
    public function getMenuNamesFromSnapshot(): array
    {
        if (empty($this->snapshot)) {
            return [];
        }

        return collect($this->snapshot)
            ->pluck('menu_name')
            ->filter()
            ->unique()
            ->values()
            ->toArray();
    }

    public function getActionLabelAttribute(): string
    {
        return match ($this->action) {
            'created'      => 'Order dibuat',
            'confirmed'    => 'Dikonfirmasi kasir',
            'completed'    => 'Selesai disajikan',
            'cancelled'    => 'Dibatalkan',
            'item_updated' => 'Item diubah',
            default        => ucfirst($this->action),
        };
    }
}