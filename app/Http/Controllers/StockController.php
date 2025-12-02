<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Http\Requests\StoreStockRequest;
use App\Http\Requests\UpdateStockRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB; // Añadido: Necesario si usas DB::raw en el modelo o aquí

class StockController extends Controller
{
    /**
     * Constructor para aplicar policies de autorización.
     */
    public function __construct()
    {
        // Asegúrate de que tienes un Policy registrado para Stock
        $this->authorizeResource(Stock::class, 'stock');
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $query = Stock::query();

        // Filtros (mejorados para usar scopes si existen)
        if ($request->filled('estado_stock')) {
            switch ($request->estado_stock) {
                case 'sin_stock':
                    $query->sinStock(); 
                    break;
                case 'stock_bajo':
                    $query->stockBajo(); 
                    break;
                case 'stock_normal':
                    // Asumiendo que stockBajo es <= min, normal es > min
                    $query->whereRaw('cantidad_actual > cantidad_minima');
                    break;
            }
        }

        if ($request->filled('categoria')) {
            // Usamos where normal, o un scope si existe. Dejamos where normal si no hay scope
            $query->where('categoria', $request->categoria); 
        }

        if ($request->filled('activo')) {
            $query->where('activo', $request->activo === '1');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('codigo', 'like', "%{$search}%")
                  ->orWhere('nombre', 'like', "%{$search}%")
                  ->orWhere('marca', 'like', "%{$search}%")
                  ->orWhere('modelo', 'like', "%{$search}%");
            });
        }

        $productos = $query->orderBy('nombre')->paginate(20);

        // Datos para filtros
        $categorias = Stock::CATEGORIAS;
        // Asume que este método estático existe y funciona en el modelo Stock
        $estadisticas = Stock::getEstadisticas(); 

        return view('stock.index', compact('productos', 'categorias', 'estadisticas'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        // CORRECCIÓN DE ERROR FATAL: ELIMINAMOS ]); Y AÑADIMOS return view
        $categorias = Stock::CATEGORIAS;

        return view('stock.create', compact('categorias'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\StoreStockRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreStockRequest $request)
    {
        $data = $request->validated();
        
        // Se repitió la lógica de subida de imagen, la dejamos una vez.
        $data['imagen'] = $this->handleImageUpload($request);

        Stock::create($data);

        return redirect()->route('stock.index')
            ->with('success', 'Producto agregado al stock exitosamente.');
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Stock  $stock
     * @return \Illuminate\Http\Response
     */
    public function show(Stock $stock)
    {
        return view('stock.show', compact('stock'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Stock  $stock
     * @return \Illuminate\Http\Response
     */
    public function edit(Stock $stock)
    {
        // CORRECCIÓN DE ERROR FATAL: REEMPLAZAMOS EL CÓDIGO INCOMPLETO POR UN return view
        $categorias = Stock::CATEGORIAS;

        return view('stock.edit', compact('stock', 'categorias'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \App\Http\Requests\UpdateStockRequest  $request
     * @param  \App\Models\Stock  $stock
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateStockRequest $request, Stock $stock)
    {
        $data = $request->validated();
        
        // CORRECCIÓN: Usamos el resultado de handleImageUpload para actualizar $data
        if ($newImagePath = $this->handleImageUpload($request, $stock->imagen)) {
            $data['imagen'] = $newImagePath;
        } else {
            // Si el campo de imagen está en blanco y no había una anterior, o si no se subió nada.
            // Si el campo no está en el request (ej. solo imagen previa), $data no incluye 'imagen'
        }

        $stock->update($data);

        return redirect()->route('stock.index')
            ->with('success', 'Producto actualizado exitosamente.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Stock  $stock
     * @return \Illuminate\Http\Response
     */
    public function destroy(Stock $stock)
    {
        // Eliminar la imagen si existe
        if ($stock->imagen) {
            Storage::disk('public')->delete($stock->imagen);
        }

        $stock->delete();
        
        return redirect()->route('stock.index')
            ->with('success', 'Producto eliminado del stock exitosamente.');
    }

    /**
     * Ajustar stock (agregar o reducir)
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Stock  $stock
     * @return \Illuminate\Http\Response
     */
    public function ajustarStock(Request $request, Stock $stock)
    {
        // Autorización manual para este método personalizado
        $this->authorize('ajustar', $stock);

        $request->validate([
            'tipo_ajuste' => 'required|in:agregar,reducir',
            'cantidad' => 'required|integer|min:1',
            'motivo' => 'nullable|string|max:255'
        ]);

        $cantidad = $request->cantidad;
        $tipo = $request->tipo_ajuste;
        $motivo = $request->motivo ?? 'Ajuste manual';

        if ($tipo === 'agregar') {
            $stock->agregarStock($cantidad, $motivo);
            $mensaje = "Se agregaron {$cantidad} unidades al stock.";
        } else {
            // Asume que reducirStock devuelve true si es exitoso, false si no hay suficiente stock
            if ($stock->reducirStock($cantidad, $motivo)) { 
                $mensaje = "Se redujeron {$cantidad} unidades del stock.";
            } else {
                return back()->with('error', 'No hay suficiente stock para reducir la cantidad solicitada.');
            }
        }

        return back()->with('success', $mensaje);
    }

    /**
     * Ver productos con stock bajo
     *
     * @return \Illuminate\Http\Response
     */
    public function stockBajo()
    {
        // Autorización manual para este método personalizado
        $this->authorize('viewAny', Stock::class);

        // Se corrigió el ->with([]) que no tenía sentido
        $productos = Stock::stockBajo()->activos()->get(); 
        
        return view('stock.stock_bajo', compact('productos'));
    }

    /**
     * Toggle estado activo/inactivo
     *
     * @param  \App\Models\Stock  $stock
     * @return \Illuminate\Http\Response
     */
    public function toggleActivo(Stock $stock)
    {
        // Autorización manual para este método personalizado
        $this->authorize('update', $stock);

        $stock->update([
            'activo' => !$stock->activo
        ]);

        $estado = $stock->activo ? 'activado' : 'desactivado';
        
        return back()->with('success', "Producto {$estado} exitosamente.");
    }

    /**
     * Maneja la subida de una imagen y elimina la anterior si existe.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string|null  $existingImagePath
     * @return string|null
     */
    private function handleImageUpload(Request $request, ?string $existingImagePath = null): ?string
    {
        if (!$request->hasFile('imagen')) {
            return $existingImagePath;
        }

        // Si hay una imagen nueva, eliminar la anterior
        if ($existingImagePath) {
            Storage::disk('public')->delete($existingImagePath);
        }

        // Guardar la nueva imagen
        $imagen = $request->file('imagen');
        return $imagen->store('stock', 'public');
    }
}