<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrdenCompraRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'proveedor' => 'required|string|max:255',
            'email_proveedor' => 'nullable|email|max:255',
            'fecha_orden' => 'required|date',
            'fecha_esperada_entrega' => 'nullable|date|after_or_equal:fecha_orden',
            'notas' => 'nullable|string',
            'productos' => 'required|array|min:1',
            'productos.*.stock_id' => 'required|exists:stock,id',
            'productos.*.cantidad' => 'required|integer|min:1',
            'productos.*.precio_unitario' => 'required|numeric|min:0',
        ];
    }

    public function messages()
    {
        return [
            'proveedor.required' => 'El proveedor es obligatorio.',
            'email_proveedor.email' => 'El email del proveedor debe ser válido.',
            'fecha_orden.required' => 'La fecha de orden es obligatoria.',
            'fecha_esperada_entrega.after_or_equal' => 'La fecha de entrega debe ser posterior a la fecha de orden.',
            'productos.required' => 'Debe agregar al menos un producto a la orden.',
            'productos.*.stock_id.required' => 'El producto es obligatorio.',
            'productos.*.stock_id.exists' => 'El producto seleccionado no existe.',
            'productos.*.cantidad.required' => 'La cantidad es obligatoria.',
            'productos.*.cantidad.min' => 'La cantidad debe ser al menos 1.',
            'productos.*.precio_unitario.required' => 'El precio unitario es obligatorio.',
            'productos.*.precio_unitario.min' => 'El precio unitario no puede ser negativo.',
        ];
    }
}
