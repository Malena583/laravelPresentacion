<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Orden de Compra {{ $orden->numero_orden }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            color: #333;
        }
        .info-section {
            margin-bottom: 20px;
        }
        .info-section table {
            width: 100%;
        }
        .info-section td {
            padding: 5px;
        }
        .info-label {
            font-weight: bold;
            width: 150px;
        }
        table.productos {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        table.productos th,
        table.productos td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        table.productos th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .total-row {
            background-color: #f9f9f9;
            font-weight: bold;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
        .estado {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 3px;
            font-weight: bold;
        }
        .estado-borrador {
            background-color: #6c757d;
            color: white;
        }
        .estado-pendiente {
            background-color: #ffc107;
            color: black;
        }
        .estado-enviada {
            background-color: #17a2b8;
            color: white;
        }
        .estado-recibida {
            background-color: #28a745;
            color: white;
        }
        .estado-cancelada {
            background-color: #dc3545;
            color: white;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>ORDEN DE COMPRA</h1>
        <h2>{{ $orden->numero_orden }}</h2>
    </div>

    <div class="info-section">
        <table>
            <tr>
                <td class="info-label">Proveedor:</td>
                <td><strong>{{ $orden->proveedor }}</strong></td>
                <td class="info-label">Estado:</td>
                <td>
                    <span class="estado estado-{{ $orden->estado }}">
                        {{ $orden->estado_formateado }}
                    </span>
                </td>
            </tr>
            <tr>
                <td class="info-label">Email:</td>
                <td>{{ $orden->email_proveedor ?? 'No especificado' }}</td>
                <td class="info-label">Fecha de Orden:</td>
                <td>{{ $orden->fecha_orden->format('d/m/Y') }}</td>
            </tr>
            <tr>
                <td class="info-label">Creado por:</td>
                <td>{{ $orden->usuario->name ?? 'Sistema' }}</td>
                <td class="info-label">Fecha Esperada:</td>
                <td>{{ $orden->fecha_esperada_entrega ? $orden->fecha_esperada_entrega->format('d/m/Y') : 'No especificada' }}</td>
            </tr>
        </table>
    </div>

    @if($orden->notas)
        <div class="info-section">
            <p><strong>Notas:</strong></p>
            <p>{{ $orden->notas }}</p>
        </div>
    @endif

    <h3>Detalle de Productos</h3>
    <table class="productos">
        <thead>
            <tr>
                <th>Código</th>
                <th>Producto</th>
                <th class="text-center">Cantidad</th>
                <th class="text-right">Precio Unitario</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($orden->detalles as $detalle)
                <tr>
                    <td>{{ $detalle->producto->codigo }}</td>
                    <td>{{ $detalle->producto->nombre }}</td>
                    <td class="text-center">{{ $detalle->cantidad_solicitada }}</td>
                    <td class="text-right">${{ number_format($detalle->precio_unitario, 2) }}</td>
                    <td class="text-right">${{ number_format($detalle->subtotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="4" class="text-right">TOTAL:</td>
                <td class="text-right">${{ number_format($orden->total, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    @if($orden->estado === 'recibida' && $orden->notas_recepcion)
        <div class="info-section">
            <h3>Información de Recepción</h3>
            <p><strong>Fecha de Recepción:</strong> {{ $orden->fecha_recepcion->format('d/m/Y') }}</p>
            <p><strong>Notas:</strong> {{ $orden->notas_recepcion }}</p>
        </div>
    @endif
</body>
</html>
