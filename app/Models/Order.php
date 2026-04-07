<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'order_code',
        'session_id',
        'table_number',
        'customer_name',
        'status',
        'order_type',
        'subtotal',
        'discount_amount',
        'total_amount',
        'notes',
        'confirmed_at',
        'completed_at',
        'cancelled_at',
        'confirmed_by',
    ];

    protected $casts = [
        'subtotal'        => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount'    => 'decimal:2',
        'confirmed_at'    => 'datetime',
        'completed_at'    => 'datetime',
        'cancelled_at'    => 'datetime',
    ];

    // Status constants — gunakan ini agar tidak ada magic string
    const STATUS_PENDING   = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    // -------------------------------------------------------
    // Boot: auto-generate order_code saat membuat order baru
    // Format: RHN-XXXXXX (6 karakter alfanumerik uppercase)
    // Contoh: RHN-A3F92K
    // -------------------------------------------------------
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $model) {
            if (empty($model->order_code)) {
                $model->order_code = self::generateUniqueCode();
            }
        });
    }

    /**
     * Generate Order Code unik format RHN-XXXXXX.
     * Loop sampai dapat kode yang belum dipakai.
     */
    public static function generateUniqueCode(): string
    {
        do {
            $code = 'RHN-' . strtoupper(Str::random(6));
        } while (self::where('order_code', $code)->exists());

        return $code;
    }

    // -------------------------------------------------------
    // Relationships
    // -------------------------------------------------------

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(OrderLog::class, 'order_id')->latest();
    }

    public function confirmedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'confirmed_by');
    }

    // -------------------------------------------------------
    // Scopes
    // -------------------------------------------------------

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', self::STATUS_CONFIRMED);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    public function scopeAnalyticsEligible($query)
    {
        // Hanya order confirmed & completed yang dihitung di analitik
        return $query->whereIn('status', [self::STATUS_CONFIRMED, self::STATUS_COMPLETED]);
    }

    public function scopeByDateRange($query, string $start, string $end)
    {
        return $query->whereBetween('confirmed_at', [$start . ' 00:00:00', $end . ' 23:59:59']);
    }

    // -------------------------------------------------------
    // State Machine: transisi status order
    // -------------------------------------------------------

    /**
     * Konfirmasi order oleh kasir.
     * Mengubah status pending → confirmed dan mencatat log.
     */
    public function confirm(Admin $admin, ?string $notes = null): bool
    {
        if ($this->status !== self::STATUS_PENDING) {
            return false;
        }

        $this->update([
            'status'       => self::STATUS_CONFIRMED,
            'confirmed_at' => now(),
            'confirmed_by' => $admin->id,
        ]);

        // Catat di order_logs
        $this->logs()->create([
            'action'                => 'confirmed',
            'notes'                 => $notes,
            'admin_id'              => $admin->id,
            'is_analytics_eligible' => true,
            'snapshot'              => $this->items->toArray(),
        ]);

        // Update sold_count di tabel menus
        foreach ($this->items as $item) {
            if ($item->menu_id) {
                Menu::find($item->menu_id)?->incrementSoldCount($item->quantity);
            }
        }

        return true;
    }

    /**
     * Batalkan order.
     */
    public function cancel(Admin $admin, ?string $reason = null): bool
    {
        if (!in_array($this->status, [self::STATUS_PENDING, self::STATUS_CONFIRMED])) {
            return false;
        }

        $this->update([
            'status'       => self::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ]);

        $this->logs()->create([
            'action'                => 'cancelled',
            'notes'                 => $reason,
            'admin_id'              => $admin->id,
            'is_analytics_eligible' => false,
            'snapshot'              => null,
        ]);

        return true;
    }

    /**
     * Selesaikan order (pesanan sudah disajikan).
     */
    public function complete(Admin $admin): bool
    {
        if ($this->status !== self::STATUS_CONFIRMED) {
            return false;
        }

        $this->update([
            'status'       => self::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);

        $this->logs()->create([
            'action'                => 'completed',
            'admin_id'              => $admin->id,
            'is_analytics_eligible' => false,
            'snapshot'              => null,
        ]);

        return true;
    }

    // -------------------------------------------------------
    // Helpers
    // -------------------------------------------------------

    /** Hitung ulang subtotal & total dari items */
    public function recalculateTotals(): void
    {
        $subtotal = $this->items()->sum('subtotal');
        $this->update([
            'subtotal'     => $subtotal,
            'total_amount' => $subtotal - $this->discount_amount,
        ]);
    }

    public function getFormattedTotalAttribute(): string
    {
        return 'Rp ' . number_format($this->total_amount, 0, ',', '.');
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            self::STATUS_PENDING   => ['label' => 'Menunggu', 'color' => 'yellow'],
            self::STATUS_CONFIRMED => ['label' => 'Dikonfirmasi', 'color' => 'blue'],
            self::STATUS_COMPLETED => ['label' => 'Selesai', 'color' => 'green'],
            self::STATUS_CANCELLED => ['label' => 'Dibatalkan', 'color' => 'red'],
            default                => ['label' => 'Unknown', 'color' => 'gray'],
        };
    }
}