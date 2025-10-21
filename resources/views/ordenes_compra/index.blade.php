@extends('layouts.admin')

@section('title', 'Órdenes de Compra')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{route('home')}}">Inicio</a></li>
<li class="breadcrumb-item active">Órdenes de Compra</li>
@endsection

@section('content')
<div class="row">
  <div class="col-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title">
          <i class="fas fa-shopping-cart mr-1"></i>
          Órdenes de Compra
        </h3>
        <div class="card-tools">
          <a href="{{ route('ordenes-compra.create') }}" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Nueva Orden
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

        <div class="row mb-3">
          <div class="col-md-12">
            <form method="GET" class="form-inline">
              <div class="form-group mr-2">
                <input type="text" class="form-control form-control-sm" name="proveedor"
                       placeholder="Buscar proveedor..." value="{{ request('proveedor') }}">
              </div>

              <div class="form-group mr-2">
                <select name="estado" class="form-control form-control-sm">
                  <option value="">Todos los estados</option>
                  @foreach($estados as $key => $estado)
                    <option value="{{ $key }}" {{ request('estado') == $key ? 'selected' : '' }}>
                      {{ $estado }}
                    </option>
                  @endforeach
                </select>
              </div>

              <button type="submit" class="btn btn-info btn-sm mr-2">
                <i class="fas fa-search"></i> Filtrar
              </button>

              <a href="{{ route('ordenes-compra.index') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-times"></i> Limpiar
              </a>
            </form>
          </div>
        </div>

        @if($ordenes->count() > 0)
          <div class="table-responsive">
            <table class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th>Número</th>
                  <th>Fecha</th>
                  <th>Proveedor</th>
                  <th>Estado</th>
                  <th>Total</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody>
                @foreach($ordenes as $orden)
                <tr>
                  <td><strong>{{ $orden->numero_orden }}</strong></td>
                  <td>{{ $orden->fecha_orden->format('d/m/Y') }}</td>
                  <td>{{ $orden->proveedor }}</td>
                  <td>
                    <span class="badge badge-{{ $orden->color_estado }}">
                      {{ $orden->estado_formateado }}
                    </span>
                  </td>
                  <td>${{ number_format($orden->total, 2) }}</td>
                  <td>
                    <div class="btn-group">
                      <a href="{{ route('ordenes-compra.show', $orden) }}" class="btn btn-info btn-sm">
                        <i class="fas fa-eye"></i>
                      </a>
                      @if(in_array($orden->estado, ['borrador', 'pendiente']))
                        <a href="{{ route('ordenes-compra.edit', $orden) }}" class="btn btn-warning btn-sm">
                          <i class="fas fa-edit"></i>
                        </a>
                      @endif
                      <a href="{{ route('ordenes-compra.pdf', $orden) }}" class="btn btn-danger btn-sm" target="_blank">
                        <i class="fas fa-file-pdf"></i>
                      </a>
                    </div>
                  </td>
                </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="d-flex justify-content-center mt-3">
            {{ $ordenes->appends(request()->query())->links() }}
          </div>
        @else
          <div class="text-center py-4">
            <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
            <h4 class="text-muted">No hay órdenes de compra</h4>
            <a href="{{ route('ordenes-compra.create') }}" class="btn btn-primary">
              <i class="fas fa-plus"></i> Crear Primera Orden
            </a>
          </div>
        @endif
      </div>
    </div>
  </div>
</div>
@endsection
