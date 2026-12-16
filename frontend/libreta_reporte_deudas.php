<?php
require '../backend/config.php';

$conn->set_charset("utf8");

// Obtener todas las deudas pendientes agrupadas por cliente
$sql = "SELECT 
            l.cliecodignom as cliente_codigo,
            l.cliente,
            l.codigofact as movifact,
            l.fecha_carga,
            l.concepto,
            l.cantidad,
            l.precio,
            l.entrada,
            l.salida,
            (l.entrada - l.salida) as saldo,
            l.estado
        FROM libreta l
        WHERE l.codigofact IS NOT NULL 
        AND l.entrada > 0
        AND (l.entrada - l.salida) > 0
        ORDER BY l.cliente, l.fecha_carga, l.id";

$result = $conn->query($sql);
$deudas = [];

while ($row = $result->fetch_assoc()) {
    $row['entrada'] = intval($row['entrada']);
    $row['salida'] = intval($row['salida']);
    $row['saldo'] = intval($row['saldo']);
    $deudas[] = $row;
}

// Agrupar por cliente
$clientes = [];
$total_entrada_general = 0;
$total_salida_general = 0;
$total_saldo_general = 0;

foreach ($deudas as $deuda) {
    $codigo = $deuda['cliente_codigo'];
    if (!isset($clientes[$codigo])) {
        $clientes[$codigo] = [
            'nombre' => $deuda['cliente'],
            'items' => [],
            'subtotal_entrada' => 0,
            'subtotal_salida' => 0,
            'subtotal_saldo' => 0
        ];
    }
    $clientes[$codigo]['items'][] = $deuda;
    $clientes[$codigo]['subtotal_entrada'] += $deuda['entrada'];
    $clientes[$codigo]['subtotal_salida'] += $deuda['salida'];
    $clientes[$codigo]['subtotal_saldo'] += $deuda['saldo'];
    $total_entrada_general += $deuda['entrada'];
    $total_salida_general += $deuda['salida'];
    $total_saldo_general += $deuda['saldo'];
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="../assets/img/favicon.ico" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Deudas Pendientes</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: #f6faff;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #00216e;
        }

        .header h1 {
            font-size: 24px;
            color: #00216e;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-info {
            text-align: right;
            font-size: 12px;
            color: #666;
        }

        /* Botones */
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .btn-primary {
            background: #00216e;
            color: white;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-print {
            background: #28a745;
            color: white;
        }

        /* Seccion de cliente */
        .cliente-section {
            background: white;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            overflow: hidden;
        }

        .cliente-header {
            background: #00216e;
            color: white;
            padding: 15px 20px;
        }

        .cliente-header h2 {
            font-size: 18px;
            font-weight: 600;
            margin: 0;
        }

        .subtotal-row {
            background: #e9ecef;
            font-weight: 700;
        }

        .subtotal-row td {
            padding: 12px 16px;
            border-top: 2px solid #00216e;
        }

        .total-general-row {
            background: #00216e;
            color: white;
            font-weight: 700;
            font-size: 14px;
        }

        .total-general-row td {
            padding: 16px;
        }

        /* Tabla */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px 16px;
            text-align: left;
            font-size: 13px;
        }

        th {
            background: #f8f9fa;
            color: #666;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e0e5ec;
        }

        tr:not(:last-child) {
            border-bottom: 1px solid #eee;
        }

        tr:hover {
            background: #f6faff;
        }

        /* Formato moneda */
        .currency {
            font-family: 'Courier New', monospace;
            font-weight: 600;
        }

        .text-right {
            text-align: right;
        }

        /* Badge estado */
        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-pendiente {
            background: #fff3cd;
            color: #856404;
        }

        .badge-parcial {
            background: #d1ecf1;
            color: #0c5460;
        }

        /* Resumen general */
        .resumen-general {
            background: linear-gradient(135deg, #00216e 0%, #00310c 100%);
            color: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-around;
            align-items: center;
        }

        .resumen-item {
            text-align: center;
        }

        .resumen-item .label {
            font-size: 12px;
            opacity: 0.8;
            margin-bottom: 5px;
        }

        .resumen-item .value {
            font-size: 28px;
            font-weight: 700;
        }

        /* Footer */
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e0e5ec;
            text-align: center;
            font-size: 12px;
            color: #999;
        }

        /* Print styles */
        @media print {
            body {
                background: white;
                padding: 0;
            }

            .btn {
                display: none !important;
            }

            .cliente-section {
                break-inside: avoid;
                box-shadow: none;
                border: 1px solid #ddd;
            }

            .resumen-general {
                background: #00216e !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .cliente-header {
                background: #00216e !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>📋 Reporte de Deudas Pendientes</h1>
            <div class="header-info">
                <div>Fecha: <?php echo date('d/m/Y H:i'); ?></div>
                <div>Total Clientes: <?php echo count($clientes); ?></div>
            </div>
        </div>

        <!-- Acciones -->
        <div style="margin-bottom: 20px; display: flex; gap: 10px;">
            <button class="btn btn-secondary" onclick="window.location.href='libreta_credito.html'">← Volver</button>
            <button class="btn btn-print" onclick="window.print()">🖨️ Imprimir</button>
            <button class="btn btn-primary" onclick="exportarExcel()">📊 Exportar Excel</button>
        </div>

        <!-- Resumen General -->
        <div class="resumen-general">
            <div class="resumen-item">
                <div class="label">Total Clientes</div>
                <div class="value"><?php echo count($clientes); ?></div>
            </div>
            <div class="resumen-item">
                <div class="label">Total Entrada</div>
                <div class="value">₲ <?php echo number_format($total_entrada_general, 0, ',', '.'); ?></div>
            </div>
            <div class="resumen-item">
                <div class="label">Total Pagado</div>
                <div class="value">₲ <?php echo number_format($total_salida_general, 0, ',', '.'); ?></div>
            </div>
            <div class="resumen-item">
                <div class="label">Total Saldo</div>
                <div class="value" style="color: #fbbf24;">₲ <?php echo number_format($total_saldo_general, 0, ',', '.'); ?></div>
            </div>
        </div>

        <!-- Detalle por Cliente -->
        <?php if (empty($clientes)): ?>
            <div style="text-align: center; padding: 60px; background: white; border-radius: 12px; color: #999;">
                <p style="font-size: 48px; margin-bottom: 16px;">✅</p>
                <p style="font-size: 18px;">No hay deudas pendientes</p>
            </div>
        <?php else: ?>
            <?php foreach ($clientes as $codigo => $cliente): ?>
                <div class="cliente-section">
                    <div class="cliente-header">
                        <h2>👤 <?php echo htmlspecialchars($cliente['nombre']); ?></h2>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Factura</th>
                                <th>Fecha</th>
                                <th>Concepto</th>
                                <th>Cant.</th>
                                <th class="text-right">Precio</th>
                                <th class="text-right">Entrada</th>
                                <th class="text-right">Pagado</th>
                                <th class="text-right">Saldo</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cliente['items'] as $item): ?>
                                <tr>
                                    <td><strong><?php echo $item['movifact']; ?></strong></td>
                                    <td><?php echo date('d/m/Y', strtotime($item['fecha_carga'])); ?></td>
                                    <td><?php echo htmlspecialchars($item['concepto']); ?></td>
                                    <td><?php echo $item['cantidad']; ?></td>
                                    <td class="text-right currency">₲ <?php echo number_format($item['precio'], 0, ',', '.'); ?></td>
                                    <td class="text-right currency">₲ <?php echo number_format($item['entrada'], 0, ',', '.'); ?></td>
                                    <td class="text-right currency">₲ <?php echo number_format($item['salida'], 0, ',', '.'); ?></td>
                                    <td class="text-right currency" style="color: #dc3545; font-weight: 700;">
                                        ₵ <?php echo number_format($item['saldo'], 0, ',', '.'); ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $item['salida'] > 0 ? 'badge-parcial' : 'badge-pendiente'; ?>">
                                            <?php echo $item['salida'] > 0 ? 'Parcial' : 'Pendiente'; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <!-- Subtotal por cliente -->
                            <tr class="subtotal-row">
                                <td colspan="5" class="text-right"><strong>SUBTOTAL <?php echo htmlspecialchars($cliente['nombre']); ?></strong></td>
                                <td class="text-right currency">₲ <?php echo number_format($cliente['subtotal_entrada'], 0, ',', '.'); ?></td>
                                <td class="text-right currency">₲ <?php echo number_format($cliente['subtotal_salida'], 0, ',', '.'); ?></td>
                                <td class="text-right currency" style="color: #dc3545;">₴ <?php echo number_format($cliente['subtotal_saldo'], 0, ',', '.'); ?></td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>

            <!-- Total General -->
            <div class="cliente-section">
                <table>
                    <tbody>
                        <tr class="total-general-row">
                            <td colspan="5" class="text-right"><strong>TOTAL GENERAL</strong></td>
                            <td class="text-right currency">₲ <?php echo number_format($total_entrada_general, 0, ',', '.'); ?></td>
                            <td class="text-right currency">₲ <?php echo number_format($total_salida_general, 0, ',', '.'); ?></td>
                            <td class="text-right currency">₴ <?php echo number_format($total_saldo_general, 0, ',', '.'); ?></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="footer">
            Sistema de Control Almacen - Reporte generado el <?php echo date('d/m/Y a las H:i'); ?>
        </div>
    </div>

    <script>
        function exportarExcel() {
            // Crear contenido CSV
            let csv = 'Cliente,Factura,Fecha,Concepto,Cantidad,Precio,Entrada,Pagado,Saldo,Estado\n';
            
            <?php foreach ($clientes as $cliente): ?>
                <?php foreach ($cliente['items'] as $item): ?>
                    csv += '"<?php echo addslashes($cliente['nombre']); ?>",<?php echo $item['movifact']; ?>,"<?php echo date('d/m/Y', strtotime($item['fecha_carga'])); ?>","<?php echo addslashes($item['concepto']); ?>",<?php echo $item['cantidad']; ?>,<?php echo $item['precio']; ?>,<?php echo $item['entrada']; ?>,<?php echo $item['salida']; ?>,<?php echo $item['saldo']; ?>,"<?php echo $item['salida'] > 0 ? 'Parcial' : 'Pendiente'; ?>"\n';
                <?php endforeach; ?>
            <?php endforeach; ?>
            
            // Agregar subtotales
            csv += '\n';
            <?php foreach ($clientes as $cliente): ?>
                csv += '"SUBTOTAL <?php echo addslashes($cliente['nombre']); ?>",?,?,?,?,<?php echo $cliente['subtotal_entrada']; ?>,<?php echo $cliente['subtotal_salida']; ?>,<?php echo $cliente['subtotal_saldo']; ?>,\n';
            <?php endforeach; ?>
            csv += '"TOTAL GENERAL",?,?,?,?,<?php echo $total_entrada_general; ?>,<?php echo $total_salida_general; ?>,<?php echo $total_saldo_general; ?>,\n';
            
            // Descargar archivo
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'deudas_pendientes_<?php echo date('Y-m-d'); ?>.csv';
            link.click();
        }
    </script>
</body>
</html>
