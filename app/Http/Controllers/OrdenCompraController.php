<?php

namespace App\Http\Controllers;

use App\Models\OrdenCompra;
use App\Models\DetalleOrdenCompra;
use App\Models\Stock;
use App\Http\Requests\StoreOrdenCompraRequest;
use App\Http\Requests\UpdateOrdenCompraRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Barryvdh\DomPDF\Facade\Pdf;

class OrdenCompraController extends Controller
{
    public function index(Request $request)
    {
        $query = OrdenCompra::with(['detalles', 'usuario']);

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('proveedor')) {
            $query->where('proveedor', 'like', '%' . $request->proveedor . '%');
        }

        $ordenes = $query->orderBy('created_at', 'desc')->paginate(20);
        $estados = OrdenCompra::ESTADOS;

        return view('ordenes_compra.index', compact('ordenes', 'estados'));
    }

    public function create(Request $request)
    {
        $proveedor = $request->get('proveedor');

        $productosStockBajo = Stock::stockBajo()
            ->activos()
            ->when($proveedor, function($q) use ($proveedor) {
                return $q->where('proveedor', $proveedor);
            })
            ->get();

        $proveedores = Stock::whereNotNull('proveedor')
            ->distinct()
            ->pluck('proveedor');

        return view('ordenes_compra.create', compact('productosStockBajo', 'proveedores', 'proveedor'));
    }

    public function store(StoreOrdenCompraRequest $request)
    {
        DB::beginTransaction();
        try {
            $data = $request->validated();

            $orden = OrdenCompra::create([
                'numero_orden' => OrdenCompra::generarNumeroOrden(),
                'proveedor' => $data['proveedor'],
                'email_proveedor' => $data['email_proveedor'] ?? null,
                'estado' => 'borrador',
                'fecha_orden' => $data['fecha_orden'],
                'fecha_esperada_entrega' => $data['fecha_esperada_entrega'] ?? null,
                'notas' => $data['notas'] ?? null,
                'usuario_id' => auth()->id(),
            ]);

            foreach ($data['productos'] as $producto) {
                DetalleOrdenCompra::create([
                    'orden_compra_id' => $orden->id,
                    'stock_id' => $producto['stock_id'],
                    'cantidad_solicitada' => $producto['cantidad'],
                    'precio_unitario' => $producto['precio_unitario'],
                ]);
            }

            $orden->calcularTotal();

            DB::commit();

            return redirect()->route('ordenes-compra.show', $orden)
                ->with('success', 'Orden de compra creada exitosamente.');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()
                ->with('error', 'Error al crear la orden de compra: ' . $e->getMessage());
        }
    }

    public function show(OrdenCompra $ordenes_compra)
    {
        $ordenes_compra->load(['detalles.producto', 'usuario']);
        return view('ordenes_compra.show', ['orden' => $ordenes_compra]);
    }

    public function edit(OrdenCompra $ordenes_compra)
    {
        if (!in_array($ordenes_compra->estado, ['borrador', 'pendiente'])) {
            return redirect()->route('ordenes-compra.show', $ordenes_compra)
                ->with('error', 'No se puede editar una orden en estado: ' . $ordenes_compra->estado_formateado);
        }

        $ordenes_compra->load('detalles.producto');
        $productos = Stock::activos()->get();

        return view('ordenes_compra.edit', ['orden' => $ordenes_compra, 'productos' => $productos]);
    }

    public function update(UpdateOrdenCompraRequest $request, OrdenCompra $ordenes_compra)
    {
        if (!in_array($ordenes_compra->estado, ['borrador', 'pendiente'])) {
            return back()->with('error', 'No se puede editar una orden en estado: ' . $ordenes_compra->estado_formateado);
        }

        DB::beginTransaction();
        try {
            $data = $request->validated();

            $ordenes_compra->update([
                'proveedor' => $data['proveedor'],
                'email_proveedor' => $data['email_proveedor'] ?? null,
                'fecha_orden' => $data['fecha_orden'],
                'fecha_esperada_entrega' => $data['fecha_esperada_entrega'] ?? null,
                'notas' => $data['notas'] ?? null,
            ]);

            $ordenes_compra->detalles()->delete();

            foreach ($data['productos'] as $producto) {
                DetalleOrdenCompra::create([
                    'orden_compra_id' => $ordenes_compra->id,
                    'stock_id' => $producto['stock_id'],
                    'cantidad_solicitada' => $producto['cantidad'],
                    'precio_unitario' => $producto['precio_unitario'],
                ]);
            }

            $ordenes_compra->calcularTotal();

            DB::commit();

            return redirect()->route('ordenes-compra.show', $ordenes_compra)
                ->with('success', 'Orden de compra actualizada exitosamente.');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()
                ->with('error', 'Error al actualizar la orden: ' . $e->getMessage());
        }
    }

    public function destroy(OrdenCompra $ordenes_compra)
    {
        if ($ordenes_compra->estado === 'recibida') {
            return back()->with('error', 'No se puede eliminar una orden recibida.');
        }

        $ordenes_compra->delete();

        return redirect()->route('ordenes-compra.index')
            ->with('success', 'Orden de compra eliminada exitosamente.');
    }

    public function cambiarEstado(Request $request, OrdenCompra $orden)
    {
        $request->validate([
            'estado' => 'required|in:' . implode(',', array_keys(OrdenCompra::ESTADOS)),
        ]);

        $orden->update(['estado' => $request->estado]);

        return back()->with('success', 'Estado actualizado a: ' . $orden->estado_formateado);
    }

    public function generarPdf(OrdenCompra $orden)
    {
        $orden->load(['detalles.producto', 'usuario']);

        $pdf = PDF::loadView('ordenes_compra.pdf', compact('orden'));

        return $pdf->download('orden-compra-' . $orden->numero_orden . '.pdf');
    }

    public function enviarEmail(Request $request, OrdenCompra $orden)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        try {
            $orden->load(['detalles.producto', 'usuario']);

            $pdf = PDF::loadView('ordenes_compra.pdf', compact('orden'));

            Mail::send('ordenes_compra.email', ['orden' => $orden], function($message) use ($orden, $request, $pdf) {
                $message->to($request->email)
                    ->subject('Orden de Compra ' . $orden->numero_orden)
                    ->attachData($pdf->output(), 'orden-compra-' . $orden->numero_orden . '.pdf');
            });

            $orden->update([
                'estado' => 'enviada',
                'email_proveedor' => $request->email,
            ]);

            return back()->with('success', 'Orden enviada por email a: ' . $request->email);

        } catch (\Exception $e) {
            return back()->with('error', 'Error al enviar email: ' . $e->getMessage());
        }
    }

    public function recibirOrden(Request $request, OrdenCompra $orden)
    {
        $request->validate([
            'detalles' => 'required|array',
            'detalles.*.cantidad_recibida' => 'required|integer|min:0',
            'notas_recepcion' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            foreach ($request->detalles as $detalleId => $data) {
                $detalle = DetalleOrdenCompra::findOrFail($detalleId);
                $detalle->update([
                    'cantidad_recibida' => $data['cantidad_recibida'],
                ]);

                if ($data['cantidad_recibida'] > 0) {
                    $detalle->producto->agregarStock($data['cantidad_recibida'], 'Recepción orden: ' . $orden->numero_orden);
                }
            }

            $orden->update([
                'estado' => 'recibida',
                'fecha_recepcion' => now(),
                'notas_recepcion' => $request->notas_recepcion,
            ]);

            DB::commit();

            return redirect()->route('ordenes-compra.show', $orden)
                ->with('success', 'Orden recibida y stock actualizado exitosamente.');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Error al recibir orden: ' . $e->getMessage());
        }
    }
}
