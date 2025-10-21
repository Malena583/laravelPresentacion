@extends('layouts.admin')

@section('title', 'Nueva Orden de Compra')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{route('home')}}">Inicio</a></li>
<li class="breadcrumb-item"><a href="{{route('ordenes-compra.index')}}">Órdenes de Compra</a></li>
<li class="breadcrumb-item active">Nueva Orden</li>
@endsection

@section('content')
<div class="row">
  <div class="col-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title">
          <i class="fas fa-plus mr-1"></i>
          Nueva Orden de Compra
        </h3>
        <div class="card-tools">
          <a href="{{ route('ordenes-compra.index') }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Volver
          </a>
        </div>
      </div>

      <form action="{{ route('ordenes-compra.store') }}" method="POST">
        @csrf
        <div class="card-body">
          @if ($errors->any())
            <div class="alert alert-danger">
              <h5><i class="icon fas fa-ban"></i> Error!</h5>
              <ul class="mb-0">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label for="proveedor">Proveedor <span class="text-danger">*</span></label>
                <select class="form-control @error('proveedor') is-invalid @enderror"
                        id="proveedor" name="proveedor" required onchange="filtrarPorProveedor()">
                  <option value="">Seleccionar proveedor</option>
                  @foreach($proveedores as $prov)
                    <option value="{{ $prov }}" {{ old('proveedor', $proveedor) == $prov ? 'selected' : '' }}>
                      {{ $prov }}
                    </option>
                  @endforeach
                  <option value="otro">Otro proveedor...</option>
                </select>
                @error('proveedor')
                  <span class="invalid-feedback">{{ $message }}</span>
                @enderror
              </div>

              <div class="form-group" id="proveedorOtro" style="display: none;">
                <label for="proveedor_otro">Nombre del Proveedor</label>
                <input type="text" class="form-control" id="proveedor_otro">
              </div>

              <div class="form-group">
                <label for="email_proveedor">Email Proveedor</label>
                <input type="email" class="form-control @error('email_proveedor') is-invalid @enderror"
                       id="email_proveedor" name="email_proveedor" value="{{ old('email_proveedor') }}">
                @error('email_proveedor')
                  <span class="invalid-feedback">{{ $message }}</span>
                @enderror
              </div>
            </div>

            <div class="col-md-6">
              <div class="form-group">
                <label for="fecha_orden">Fecha de Orden <span class="text-danger">*</span></label>
                <input type="date" class="form-control @error('fecha_orden') is-invalid @enderror"
                       id="fecha_orden" name="fecha_orden" value="{{ old('fecha_orden', date('Y-m-d')) }}" required>
                @error('fecha_orden')
                  <span class="invalid-feedback">{{ $message }}</span>
                @enderror
              </div>

              <div class="form-group">
                <label for="fecha_esperada_entrega">Fecha Esperada de Entrega</label>
                <input type="date" class="form-control @error('fecha_esperada_entrega') is-invalid @enderror"
                       id="fecha_esperada_entrega" name="fecha_esperada_entrega" value="{{ old('fecha_esperada_entrega') }}">
                @error('fecha_esperada_entrega')
                  <span class="invalid-feedback">{{ $message }}</span>
                @enderror
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-12">
              <div class="form-group">
                <label for="notas">Notas</label>
                <textarea class="form-control" id="notas" name="notas" rows="2">{{ old('notas') }}</textarea>
              </div>
            </div>
          </div>

          <hr>

          <h4>Productos <span class="text-danger">*</span></h4>

          @if($productosStockBajo->count() > 0)
            <div class="alert alert-warning">
              <i class="fas fa-exclamation-triangle"></i>
              Se muestran productos con stock bajo del proveedor seleccionado. Puedes seleccionar cuáles agregar a la orden.
            </div>
          @endif

          <div class="table-responsive">
            <table class="table table-bordered" id="productosTable">
              <thead>
                <tr>
                  <th width="50">
                    <input type="checkbox" id="selectAll">
                  </th>
                  <th>Producto</th>
                  <th>Stock Actual</th>
                  <th>Stock Mínimo</th>
                  <th>Sugerido</th>
                  <th>Cantidad</th>
                  <th>Precio Unit.</th>
                  <th>Subtotal</th>
                </tr>
              </thead>
              <tbody>
                @forelse($productosStockBajo as $index => $producto)
                  @php
                    $cantidadSugerida = max($producto->cantidad_maxima - $producto->cantidad_actual, $producto->cantidad_minima);
                  @endphp
                  <tr class="producto-row">
                    <td class="text-center">
                      <input type="checkbox" class="producto-check" data-index="{{ $index }}">
                    </td>
                    <td>
                      <strong>{{ $producto->nombre }}</strong><br>
                      <small class="text-muted">{{ $producto->codigo }}</small>
                    </td>
                    <td class="text-center">
                      <span class="badge badge-{{ $producto->color_stock }}">
                        {{ $producto->cantidad_actual }}
                      </span>
                    </td>
                    <td class="text-center">{{ $producto->cantidad_minima }}</td>
                    <td class="text-center">
                      <strong>{{ $cantidadSugerida }}</strong>
                    </td>
                    <td>
                      <input type="hidden" name="productos[{{ $index }}][stock_id]" value="{{ $producto->id }}" disabled>
                      <input type="number" class="form-control form-control-sm cantidad-input"
                             name="productos[{{ $index }}][cantidad]"
                             value="{{ $cantidadSugerida }}" min="1" disabled
                             data-index="{{ $index }}">
                    </td>
                    <td>
                      <input type="number" step="0.01" class="form-control form-control-sm precio-input"
                             name="productos[{{ $index }}][precio_unitario]"
                             value="{{ $producto->precio_compra }}" min="0" disabled
                             data-index="{{ $index }}">
                    </td>
                    <td class="text-right subtotal-cell" data-index="{{ $index }}">
                      $0.00
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="8" class="text-center">
                      No hay productos con stock bajo para este proveedor
                    </td>
                  </tr>
                @endforelse
              </tbody>
              <tfoot>
                <tr>
                  <th colspan="7" class="text-right">Total:</th>
                  <th class="text-right" id="totalGeneral">$0.00</th>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>

        <div class="card-footer">
          <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> Crear Orden de Compra
          </button>
          <a href="{{ route('ordenes-compra.index') }}" class="btn btn-secondary">
            <i class="fas fa-times"></i> Cancelar
          </a>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
  // Seleccionar todos
  $('#selectAll').on('change', function() {
    $('.producto-check').prop('checked', this.checked).trigger('change');
  });

  // Al cambiar el checkbox de producto
  $('.producto-check').on('change', function() {
    const index = $(this).data('index');
    const isChecked = $(this).is(':checked');
    const row = $(this).closest('tr');

    row.find('input[name^="productos"]').prop('disabled', !isChecked);

    if (isChecked) {
      row.addClass('table-success');
      calcularSubtotal(index);
    } else {
      row.removeClass('table-success');
      $(`.subtotal-cell[data-index="${index}"]`).text('$0.00');
    }

    calcularTotal();
  });

  // Al cambiar cantidad o precio
  $('.cantidad-input, .precio-input').on('input', function() {
    const index = $(this).data('index');
    calcularSubtotal(index);
    calcularTotal();
  });

  // Calcular subtotal de una fila
  function calcularSubtotal(index) {
    const cantidad = parseFloat($(`.cantidad-input[data-index="${index}"]`).val()) || 0;
    const precio = parseFloat($(`.precio-input[data-index="${index}"]`).val()) || 0;
    const subtotal = cantidad * precio;

    $(`.subtotal-cell[data-index="${index}"]`).text('$' + subtotal.toFixed(2));
  }

  // Calcular total general
  function calcularTotal() {
    let total = 0;
    $('.producto-check:checked').each(function() {
      const index = $(this).data('index');
      const cantidad = parseFloat($(`.cantidad-input[data-index="${index}"]`).val()) || 0;
      const precio = parseFloat($(`.precio-input[data-index="${index}"]`).val()) || 0;
      total += cantidad * precio;
    });

    $('#totalGeneral').text('$' + total.toFixed(2));
  }

  // Proveedor otro
  $('#proveedor').on('change', function() {
    if ($(this).val() === 'otro') {
      $('#proveedorOtro').show();
      $('#proveedor_otro').attr('required', true);
    } else {
      $('#proveedorOtro').hide();
      $('#proveedor_otro').attr('required', false);
    }
  });

  // Antes de enviar el formulario
  $('form').on('submit', function(e) {
    const proveedorSelect = $('#proveedor').val();
    if (proveedorSelect === 'otro') {
      const otroProveedor = $('#proveedor_otro').val();
      if (otroProveedor) {
        $('#proveedor').val(otroProveedor);
      }
    }
  });
});

function filtrarPorProveedor() {
  const proveedor = document.getElementById('proveedor').value;
  if (proveedor && proveedor !== 'otro') {
    window.location.href = '{{ route("ordenes-compra.create") }}?proveedor=' + encodeURIComponent(proveedor);
  }
}
</script>
@endpush
