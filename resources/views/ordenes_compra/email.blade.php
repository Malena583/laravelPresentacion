<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #007bff;
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 5px 5px 0 0;
        }
        .content {
            background-color: #f9f9f9;
            padding: 30px;
            border: 1px solid #ddd;
        }
        .footer {
            background-color: #333;
            color: white;
            padding: 15px;
            text-align: center;
            font-size: 12px;
            border-radius: 0 0 5px 5px;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        table th,
        table td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        table th {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Nueva Orden de Compra</h1>
            <h2>{{ $orden->numero_orden }}</h2>
        </div>

        <div class="content">
            <p>Estimado proveedor <strong>{{ $orden->proveedor }}</strong>,</p>

            <p>Le enviamos la siguiente orden de compra para su procesamiento:</p>

            <table>
                <tr>
                    <th>Número de Orden:</th>
                    <td>{{ $orden->numero_orden }}</td>
                </tr>
                <tr>
                    <th>Fecha de Orden:</th>
                    <td>{{ $orden->fecha_orden->format('d/m/Y') }}</td>
                </tr>
                <tr>
                    <th>Fecha Esperada de Entrega:</th>
                    <td>{{ $orden->fecha_esperada_entrega ? $orden->fecha_esperada_entrega->format('d/m/Y') : 'A coordinar' }}</td>
                </tr>
                <tr>
                    <th>Total:</th>
                    <td><strong>${{ number_format($orden->total, 2) }}</strong></td>
                </tr>
            </table>

            <h3>Productos Solicitados:</h3>
            <table>
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Precio Unit.</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orden->detalles as $detalle)
                        <tr>
                            <td>{{ $detalle->producto->codigo }}</td>
                            <td>{{ $detalle->producto->nombre }}</td>
                            <td>{{ $detalle->cantidad_solicitada }}</td>
                            <td>${{ number_format($detalle->precio_unitario, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if($orden->notas)
                <h3>Notas Adicionales:</h3>
                <p>{{ $orden->notas }}</p>
            @endif

            <p>Adjuntamos el PDF con la orden completa para su archivo.</p>

            <p>Por favor, confirme la recepción de esta orden y la fecha estimada de entrega.</p>

            <p>Saludos cordiales,</p>
        </div>

        <div class="footer">
            <p>Este es un correo automático, por favor no responder.</p>
        </div>
    </div>
</body>
</html>
