<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AprioriResult extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'antecedent',
        'consequent',
        'support',
        'confidence',
        'lift',
        'transaction_count',
        'min_support_used',
        'min_confidence_used',
        'period_start',
        'period_end',
        'computed_at',
    ];

    protected $casts = [
        'antecedent'          => 'array',
        'consequent'          => 'array',
        'support'             => 'decimal:6',
        'confidence'          => 'decimal:6',
        'lift'                => 'decimal:4',
        'transaction_count'   => 'integer',
        'min_support_used'    => 'decimal:6',
        'min_confidence_used' => 'decimal:6',
        'period_start'        => 'date',
        'period_end'          => 'date',
        'computed_at'         => 'datetime',
    ];

    // -------------------------------------------------------
    // Boot
    // -------------------------------------------------------
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $model) {
            $model->computed_at = now();
        });
    }

    // -------------------------------------------------------
    // Scopes
    // -------------------------------------------------------

    public function scopeStrongRules($query, float $minLift = 1.0)
    {
        return $query->where('lift', '>=', $minLift)
                     ->orderByDesc('lift');
    }

    public function scopeLatestBatch($query)
    {
        // Ambil hanya hasil komputasi terbaru
        $latest = self::max('computed_at');
        return $query->where('computed_at', $latest);
    }

    // -------------------------------------------------------
    // Helpers
    // -------------------------------------------------------

    /** Format aturan asosiasi jadi string: "Kopi Susu + Croissant → Matcha Latte" */
    public function getRuleStringAttribute(): string
    {
        $antecedent  = implode(' + ', $this->antecedent ?? []);
        $consequent  = implode(' + ', $this->consequent ?? []);

        return "{$antecedent} → {$consequent}";
    }

    public function getSupportPercentAttribute(): string
    {
        return number_format($this->support * 100, 1) . '%';
    }

    public function getConfidencePercentAttribute(): string
    {
        return number_format($this->confidence * 100, 1) . '%';
    }

    public function getLiftLabelAttribute(): string
    {
        if ($this->lift >= 1.5) return 'Kuat';
        if ($this->lift >= 1.0) return 'Positif';
        return 'Lemah';
    }
}