<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetalleOrdenCompra extends Model
{
    use HasFactory;

    protected $table = 'detalle_orden_compra';

    protected $fillable = [
        'orden_compra_id',
        'stock_id',
        'cantidad_solicitada',
        'cantidad_recibida',
        'precio_unitario',
        'subtotal',
        'observaciones',
    ];

    protected $casts = [
        'cantidad_solicitada' => 'integer',
        'cantidad_recibida' => 'integer',
        'precio_unitario' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    /**
     * Relación con la orden de compra
     */
    public function ordenCompra()
    {
        return $this->belongsTo(OrdenCompra::class, 'orden_compra_id');
    }

    /**
     * Relación con el producto en stock
     */
    public function producto()
    {
        return $this->belongsTo(Stock::class, 'stock_id');
    }

    /**
     * Accessor para cantidad pendiente
     */
    public function getCantidadPendienteAttribute()
    {
        return $this->cantidad_solicitada - $this->cantidad_recibida;
    }

    /**
     * Accessor para verificar si está completo
     */
    public function getEstaCompletoAttribute()
    {
        return $this->cantidad_recibida >= $this->cantidad_solicitada;
    }

    /**
     * Calcular subtotal automáticamente
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($detalle) {
            $detalle->subtotal = $detalle->cantidad_solicitada * $detalle->precio_unitario;
        });
    }
}
