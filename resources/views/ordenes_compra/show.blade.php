@extends('layouts.admin')

@section('title', 'Orden de Compra: ' . $orden->numero_orden)

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{route('home')}}">Inicio</a></li>
<li class="breadcrumb-item"><a href="{{route('ordenes-compra.index')}}">Órdenes de Compra</a></li>
<li class="breadcrumb-item active">{{ $orden->numero_orden }}</li>
@endsection

@section('content')
<div class="row">
  <div class="col-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title">
          <i class="fas fa-file-invoice mr-1"></i>
          Orden de Compra: {{ $orden->numero_orden }}
        </h3>
        <div class="card-tools">
          @if(in_array($orden->estado, ['borrador', 'pendiente']))
            <a href="{{ route('ordenes-compra.edit', $orden) }}" class="btn btn-warning btn-sm">
              <i class="fas fa-edit"></i> Editar
            </a>
          @endif
          <a href="{{ route('ordenes-compra.pdf', $orden) }}" class="btn btn-danger btn-sm" target="_blank">
            <i class="fas fa-file-pdf"></i> PDF
          </a>
          <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#modalEmail">
            <i class="fas fa-envelope"></i> Enviar Email
          </button>
          <a href="{{ route('ordenes-compra.index') }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Volver
          </a>
        </div>
      </div>

      <div class="card-body">
        @if(session('success'))
          <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="icon fas fa-check"></i> {{ session('success') }}
          </div>
        @endif

        @if(session('error'))
          <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="icon fas fa-ban"></i> {{ session('error') }}
          </div>
        @endif

        <div class="row">
          <div class="col-md-6">
            <h5>Información General</h5>
            <table class="table table-sm">
              <tr>
                <td><strong>Número de Orden:</strong></td>
                <td>{{ $orden->numero_orden }}</td>
              </tr>
              <tr>
                <td><strong>Proveedor:</strong></td>
                <td>{{ $orden->proveedor }}</td>
              </tr>
              <tr>
                <td><strong>Email Proveedor:</strong></td>
                <td>{{ $orden->email_proveedor ?? 'No especificado' }}</td>
              </tr>
              <tr>
                <td><strong>Estado:</strong></td>
                <td>
                  <span class="badge badge-{{ $orden->color_estado }}">
                    {{ $orden->estado_formateado }}
                  </span>
                  @if($orden->estado !== 'recibida' && $orden->estado !== 'cancelada')
                    <button type="button" class="btn btn-xs btn-link" data-toggle="modal" data-target="#modalCambiarEstado">
                      <i class="fas fa-edit"></i>
                    </button>
                  @endif
                </td>
              </tr>
              <tr>
                <td><strong>Creado por:</strong></td>
                <td>{{ $orden->usuario->name ?? 'Sistema' }}</td>
              </tr>
            </table>
          </div>

          <div class="col-md-6">
            <h5>Fechas</h5>
            <table class="table table-sm">
              <tr>
                <td><strong>Fecha de Orden:</strong></td>
                <td>{{ $orden->fecha_orden->format('d/m/Y') }}</td>
              </tr>
              <tr>
                <td><strong>Fecha Esperada:</strong></td>
                <td>{{ $orden->fecha_esperada_entrega ? $orden->fecha_esperada_entrega->format('d/m/Y') : 'No especificada' }}</td>
              </tr>
              @if($orden->fecha_recepcion)
                <tr>
                  <td><strong>Fecha de Recepción:</strong></td>
                  <td>{{ $orden->fecha_recepcion->format('d/m/Y') }}</td>
                </tr>
              @endif
              <tr>
                <td><strong>Total:</strong></td>
                <td><h4 class="text-primary">${{ number_format($orden->total, 2) }}</h4></td>
              </tr>
            </table>
          </div>
        </div>

        @if($orden->notas)
          <div class="row mt-3">
            <div class="col-12">
              <h5>Notas</h5>
              <p>{{ $orden->notas }}</p>
            </div>
          </div>
        @endif

        <hr>

        <h5>Productos</h5>
        <div class="table-responsive">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>Producto</th>
                <th>Cantidad Solicitada</th>
                <th>Cantidad Recibida</th>
                <th>Precio Unitario</th>
                <th>Subtotal</th>
              </tr>
            </thead>
            <tbody>
              @foreach($orden->detalles as $detalle)
                <tr>
                  <td>
                    <strong>{{ $detalle->producto->nombre }}</strong><br>
                    <small class="text-muted">{{ $detalle->producto->codigo }}</small>
                  </td>
                  <td class="text-center">{{ $detalle->cantidad_solicitada }}</td>
                  <td class="text-center">
                    <span class="badge badge-{{ $detalle->esta_completo ? 'success' : 'warning' }}">
                      {{ $detalle->cantidad_recibida }}
                    </span>
                  </td>
                  <td class="text-right">${{ number_format($detalle->precio_unitario, 2) }}</td>
                  <td class="text-right">${{ number_format($detalle->subtotal, 2) }}</td>
                </tr>
              @endforeach
            </tbody>
            <tfoot>
              <tr>
                <th colspan="4" class="text-right">Total:</th>
                <th class="text-right">${{ number_format($orden->total, 2) }}</th>
              </tr>
            </tfoot>
          </table>
        </div>

        @if($orden->estado === 'enviada' || $orden->estado === 'pendiente')
          <div class="mt-3">
            <button type="button" class="btn btn-success" data-toggle="modal" data-target="#modalRecibir">
              <i class="fas fa-check"></i> Marcar como Recibida
            </button>
          </div>
        @endif

        @if($orden->notas_recepcion)
          <div class="row mt-3">
            <div class="col-12">
              <h5>Notas de Recepción</h5>
              <p>{{ $orden->notas_recepcion }}</p>
            </div>
          </div>
        @endif
      </div>
    </div>
  </div>
</div>

<!-- Modal para enviar email -->
<div class="modal fade" id="modalEmail" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-info">
        <h5 class="modal-title">Enviar Orden por Email</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <form action="{{ route('ordenes-compra.enviar-email', $orden) }}" method="POST">
        @csrf
        <div class="modal-body">
          <div class="form-group">
            <label>Email del Proveedor</label>
            <input type="email" class="form-control" name="email"
                   value="{{ $orden->email_proveedor }}" required>
          </div>
          <p class="text-muted">
            <small>Se enviará un PDF con la orden de compra al email especificado.</small>
          </p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-info">
            <i class="fas fa-paper-plane"></i> Enviar
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal para cambiar estado -->
<div class="modal fade" id="modalCambiarEstado" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-warning">
        <h5 class="modal-title">Cambiar Estado</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <form action="{{ route('ordenes-compra.cambiar-estado', $orden) }}" method="POST">
        @csrf
        @method('PATCH')
        <div class="modal-body">
          <div class="form-group">
            <label>Nuevo Estado</label>
            <select class="form-control" name="estado" required>
              @foreach(\App\Models\OrdenCompra::ESTADOS as $key => $estado)
                <option value="{{ $key }}" {{ $orden->estado == $key ? 'selected' : '' }}>
                  {{ $estado }}
                </option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-warning">
            <i class="fas fa-sync"></i> Cambiar Estado
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal para recibir orden -->
<div class="modal fade" id="modalRecibir" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-success">
        <h5 class="modal-title">Recibir Orden de Compra</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <form action="{{ route('ordenes-compra.recibir', $orden) }}" method="POST">
        @csrf
        <div class="modal-body">
          <p>Ingresa las cantidades recibidas para cada producto:</p>
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>Producto</th>
                <th>Solicitado</th>
                <th>Recibido</th>
              </tr>
            </thead>
            <tbody>
              @foreach($orden->detalles as $detalle)
                <tr>
                  <td>{{ $detalle->producto->nombre }}</td>
                  <td>{{ $detalle->cantidad_solicitada }}</td>
                  <td>
                    <input type="number" class="form-control"
                           name="detalles[{{ $detalle->id }}][cantidad_recibida]"
                           value="{{ $detalle->cantidad_solicitada }}"
                           min="0" max="{{ $detalle->cantidad_solicitada }}" required>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
          <div class="form-group">
            <label>Notas de Recepción</label>
            <textarea class="form-control" name="notas_recepcion" rows="3"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-success">
            <i class="fas fa-check"></i> Confirmar Recepción
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
