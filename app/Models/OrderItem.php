<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    public $timestamps = false; // Hanya pakai created_at manual

    protected $fillable = [
        'order_id',
        'menu_id',
        'menu_name',
        'unit_price',
        'quantity',
        'subtotal',
        'notes',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'subtotal'   => 'decimal:2',
        'quantity'   => 'integer',
        'created_at' => 'datetime',
    ];

    // -------------------------------------------------------
    // Boot: hitung subtotal otomatis
    // -------------------------------------------------------
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $model) {
            // Auto-set created_at
            $model->created_at = now();

            // Auto-hitung subtotal
            $model->subtotal = $model->unit_price * $model->quantity;

            // Auto-copy nama menu jika belum diset
            if (empty($model->menu_name) && $model->menu_id) {
                $menu = Menu::find($model->menu_id);
                if ($menu) {
                    $model->menu_name = $menu->name;
                    // Gunakan harga dari menu jika unit_price belum diset
                    if (empty($model->unit_price)) {
                        $model->unit_price = $menu->price;
                        $model->subtotal   = $menu->price * $model->quantity;
                    }
                }
            }
        });
    }

    // -------------------------------------------------------
    // Relationships
    // -------------------------------------------------------

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /** Relasi ke menu master — bisa null jika menu sudah dihapus */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }

    // -------------------------------------------------------
    // Helpers
    // -------------------------------------------------------

    public function getFormattedSubtotalAttribute(): string
    {
        return 'Rp ' . number_format($this->subtotal, 0, ',', '.');
    }

    public function getFormattedUnitPriceAttribute(): string
    {
        return 'Rp ' . number_format($this->unit_price, 0, ',', '.');
    }
}