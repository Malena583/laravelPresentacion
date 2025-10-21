<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrdenCompra extends Model
{
    use HasFactory;

    protected $table = 'ordenes_compra';

    protected $fillable = [
        'numero_orden',
        'proveedor',
        'email_proveedor',
        'estado',
        'fecha_orden',
        'fecha_esperada_entrega',
        'fecha_recepcion',
        'subtotal',
        'total',
        'notas',
        'notas_recepcion',
        'usuario_id',
    ];

    protected $casts = [
        'fecha_orden' => 'date',
        'fecha_esperada_entrega' => 'date',
        'fecha_recepcion' => 'date',
        'subtotal' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    // Estados posibles
    const ESTADOS = [
        'borrador' => 'Borrador',
        'pendiente' => 'Pendiente',
        'enviada' => 'Enviada',
        'recibida' => 'Recibida',
        'cancelada' => 'Cancelada',
    ];

    /**
     * Relación con detalles de la orden
     */
    public function detalles()
    {
        return $this->hasMany(DetalleOrdenCompra::class, 'orden_compra_id');
    }

    /**
     * Relación con usuario que creó la orden
     */
    public function usuario()
    {
        return $this->belongsTo(\App\Models\User::class, 'usuario_id');
    }

    /**
     * Scope para filtrar por estado
     */
    public function scopeConEstado($query, $estado)
    {
        return $query->where('estado', $estado);
    }

    /**
     * Scope para órdenes pendientes o enviadas
     */
    public function scopePendientes($query)
    {
        return $query->whereIn('estado', ['pendiente', 'enviada']);
    }

    /**
     * Accessor para estado formateado
     */
    public function getEstadoFormateadoAttribute()
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    /**
     * Accessor para color según estado
     */
    public function getColorEstadoAttribute()
    {
        return match($this->estado) {
            'borrador' => 'secondary',
            'pendiente' => 'warning',
            'enviada' => 'info',
            'recibida' => 'success',
            'cancelada' => 'danger',
            default => 'secondary',
        };
    }

    /**
     * Generar número de orden automático
     */
    public static function generarNumeroOrden()
    {
        $year = date('Y');
        $month = date('m');

        $ultimaOrden = self::where('numero_orden', 'like', "OC-{$year}{$month}%")
            ->orderBy('numero_orden', 'desc')
            ->first();

        if ($ultimaOrden) {
            $ultimoNumero = (int) substr($ultimaOrden->numero_orden, -4);
            $nuevoNumero = $ultimoNumero + 1;
        } else {
            $nuevoNumero = 1;
        }

        return sprintf('OC-%s%s%04d', $year, $month, $nuevoNumero);
    }

    /**
     * Calcular total de la orden
     */
    public function calcularTotal()
    {
        $subtotal = $this->detalles->sum('subtotal');
        $this->subtotal = $subtotal;
        $this->total = $subtotal;
        $this->save();
    }

    /**
     * Verificar si está completamente recibida
     */
    public function estaCompletamenteRecibida()
    {
        foreach ($this->detalles as $detalle) {
            if ($detalle->cantidad_recibida < $detalle->cantidad_solicitada) {
                return false;
            }
        }
        return true;
    }
}
