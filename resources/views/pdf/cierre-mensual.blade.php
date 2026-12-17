<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cierre Mensual {{ $cierre->nombre_mes }} {{ $cierre->anio }}</title>
    <style>
        @page {
            margin: 24px 28px;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            line-height: 1.38;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #6d28d9;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .clinic-title {
            font-size: 16px;
            font-weight: bold;
            color: #4c1d95;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .clinic-subtitle {
            font-size: 9.5px;
            color: #64748b;
        }
        .doc-title-box {
            text-align: right;
        }
        .doc-badge {
            background-color: #f5f3ff;
            border: 1px solid #ddd6fe;
            color: #5b21b6;
            padding: 3px 9px;
            font-weight: bold;
            font-size: 10px;
            border-radius: 4px;
            display: inline-block;
        }
        .doc-number {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 3px;
        }
        .status-pill {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-cerrado { background-color: #dcfce7; color: #15803d; border: 1px solid #86efac; }
        .status-borrador { background-color: #fef3c7; color: #b45309; border: 1px solid #fcd34d; }
        .section-title {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            color: #0f172a;
            background-color: #f1f5f9;
            padding: 4px 8px;
            border-left: 3px solid #6d28d9;
            margin-top: 12px;
            margin-bottom: 6px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .info-table td {
            padding: 3px 6px;
            font-size: 9.5px;
            vertical-align: top;
        }
        .info-label {
            font-weight: bold;
            color: #475569;
            width: 17%;
        }
        .info-value {
            color: #0f172a;
            width: 33%;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 6px -6px 10px -6px;
        }
        .kpi-cell {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px 10px;
            background-color: #f8fafc;
            width: 25%;
            vertical-align: top;
        }
        .kpi-label {
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
        }
        .kpi-value {
            font-size: 13px;
            font-weight: bold;
            font-family: Courier, monospace;
            margin-top: 3px;
        }
        .kpi-sub {
            font-size: 8.5px;
            color: #64748b;
            margin-top: 2px;
        }
        .text-emerald { color: #059669; }
        .text-rose { color: #dc2626; }
        .text-violet { color: #6d28d9; }
        .text-amber { color: #b45309; }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            margin-bottom: 8px;
        }
        .data-table th {
            background-color: #f8fafc;
            color: #334155;
            font-weight: bold;
            text-align: left;
            padding: 4.5px 6px;
            border: 1px solid #cbd5e1;
            font-size: 8.5px;
            text-transform: uppercase;
        }
        .data-table td {
            padding: 4px 6px;
            border: 1px solid #e2e8f0;
            font-size: 9px;
            vertical-align: top;
        }
        .data-table tfoot td {
            background-color: #f1f5f9;
            font-weight: bold;
            border-top: 1.5px solid #94a3b8;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .font-mono { font-family: Courier, monospace; }
        .two-col {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        .two-col > tbody > tr > td {
            width: 50%;
            vertical-align: top;
        }
        .notes-box {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            border-radius: 5px;
            padding: 7px 9px;
            font-size: 9.5px;
            margin-top: 8px;
        }
        .signatures {
            margin-top: 38px;
            width: 100%;
        }
        .signature-box {
            text-align: center;
            width: 50%;
        }
        .signature-line {
            border-top: 1px solid #64748b;
            width: 76%;
            margin: 0 auto;
            padding-top: 4px;
            font-size: 9.5px;
            color: #475569;
        }
    </style>
</head>
<body>

    <!-- Cabecera Oficial -->
    <table class="header-table">
        <tr>
            <td style="width: 58%; vertical-align: top;">
                <div class="clinic-title">CLINICA BOLIVIANA AMERICANA</div>
                <div class="clinic-subtitle">
                    <strong>Sucursal:</strong> {{ $cierre->sucursal->nombre ?? 'Consolidado General' }}<br>
                    <strong>Dirección:</strong> {{ $cierre->sucursal->direccion ?? 'Sede Principal' }} &bull;
                    <strong>Teléfono:</strong> {{ $cierre->sucursal->telefono ?? 'S/N' }}<br>
                    <strong>Estado Financiero y Liquidación Mensual de Utilidades</strong>
                </div>
            </td>
            <td class="doc-title-box" style="width: 42%; vertical-align: top;">
                <div class="doc-badge">CIERRE MENSUAL DE CAJA</div>
                <div class="doc-number">{{ strtoupper($cierre->nombre_mes) }} {{ $cierre->anio }}</div>
                <div style="font-size: 9px; color: #64748b; margin-top: 3px;">
                    Emisión: {{ $fechaEmision }} &bull;
                    @if ($cierre->estado === 'Cerrado')
                        <span class="status-pill status-cerrado">CERRADO</span>
                    @else
                        <span class="status-pill status-borrador">BORRADOR</span>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <!-- 1. Datos Generales del Período -->
    <table class="info-table">
        <tr>
            <td class="info-label">Período Liquidado:</td>
            <td class="info-value font-bold">{{ $cierre->nombre_mes }} {{ $cierre->anio }}</td>
            <td class="info-label">Rango de Corte:</td>
            <td class="info-value font-mono">{{ $cierre->fecha_inicio?->format('d/m/Y') }} al {{ $cierre->fecha_fin?->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td class="info-label">Sede / Sucursal:</td>
            <td class="info-value">{{ $cierre->sucursal->nombre ?? 'Todas las sedes' }}</td>
            <td class="info-label">Responsable Apertura:</td>
            <td class="info-value">{{ $cierre->user->nombre_completo ?? $cierre->user->name ?? 'Administrador' }}</td>
        </tr>
    </table>

    <!-- 2. Indicadores Clave del Balance -->
    <table class="kpi-table">
        <tr>
            <td class="kpi-cell" style="border-left: 3px solid #059669;">
                <div class="kpi-label">Total Ingresos</div>
                <div class="kpi-value text-emerald">Bs. {{ number_format($resumen['total_ingresos'], 2) }}</div>
                <div class="kpi-sub">{{ $ingresos->count() }} partida(s) de ingreso</div>
            </td>
            <td class="kpi-cell" style="border-left: 3px solid #dc2626;">
                <div class="kpi-label">Total Egresos</div>
                <div class="kpi-value text-rose">Bs. {{ number_format($resumen['total_egresos'], 2) }}</div>
                <div class="kpi-sub">{{ $egresos->count() }} partida(s) de egreso</div>
            </td>
            <td class="kpi-cell" style="border-left: 3px solid #0284c7;">
                <div class="kpi-label">Clínicos vs Operativos</div>
                <div class="kpi-value" style="color: #0369a1;">Bs. {{ number_format($resumen['egresos_clinicos'], 2) }}</div>
                <div class="kpi-sub">Operativos: Bs. {{ number_format($resumen['egresos_operativos'], 2) }}</div>
            </td>
            <td class="kpi-cell" style="border-left: 3px solid {{ $resumen['utilidad_neta'] >= 0 ? '#6d28d9' : '#dc2626' }}; background-color: {{ $resumen['utilidad_neta'] >= 0 ? '#f5f3ff' : '#fef2f2' }};">
                <div class="kpi-label">Utilidad Neta Real</div>
                <div class="kpi-value {{ $resumen['utilidad_neta'] >= 0 ? 'text-violet' : 'text-rose' }}">
                    Bs. {{ number_format($resumen['utilidad_neta'], 2) }}
                </div>
                <div class="kpi-sub">{{ $resumen['utilidad_neta'] >= 0 ? 'Superávit del período' : 'Déficit del período' }}</div>
            </td>
        </tr>
    </table>

    <!-- 3. Conciliación de Proformas (Descuentos) y Flujo por Canal de Pago -->
    <div class="section-title">1. Conciliación de Proformas, Descuentos y Canales de Pago</div>
    <table class="two-col">
        <tr>
            <td style="padding-right: 6px;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th colspan="2">Conciliación de Proformas del Período</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Proformas Liquidadas / Cobradas ({{ $resumen['proformas_cobradas_count'] }}) — Costo Bruto</td>
                            <td class="text-right font-mono font-bold">Bs. {{ number_format($resumen['proformas_bruto'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="text-amber font-bold">(-) Descuentos Otorgados a Pacientes</td>
                            <td class="text-right font-mono font-bold text-amber">- Bs. {{ number_format($resumen['proformas_descuentos'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="font-bold">Total Neto Facturado en Proformas</td>
                            <td class="text-right font-mono font-bold">Bs. {{ number_format($resumen['proformas_neto'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="text-emerald font-bold">Efectivamente Cobrado en Caja (Mes)</td>
                            <td class="text-right font-mono font-bold text-emerald">Bs. {{ number_format($resumen['proformas_cobrado_mes'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="text-rose">Proformas del Mes con Saldo Pendiente ({{ $resumen['proformas_pendientes_count'] }})</td>
                            <td class="text-right font-mono font-bold text-rose">Bs. {{ number_format($resumen['proformas_saldo_pendiente'], 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
            <td style="padding-left: 6px;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Método de Pago (Caja)</th>
                            <th class="text-right">Ingresos</th>
                            <th class="text-right">Salidas</th>
                            <th class="text-right">Neto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $totCanalIng = 0;
                            $totCanalEgr = 0;
                        @endphp
                        @foreach ($resumen['por_metodo_pago'] as $metodo => $vals)
                            @php
                                $totCanalIng += $vals['ingresos'];
                                $totCanalEgr += $vals['egresos'];
                            @endphp
                            <tr>
                                <td class="font-bold">{{ $metodo }}</td>
                                <td class="text-right font-mono text-emerald">{{ number_format($vals['ingresos'], 2) }}</td>
                                <td class="text-right font-mono text-rose">{{ number_format($vals['egresos'], 2) }}</td>
                                <td class="text-right font-mono font-bold">{{ number_format($vals['neto'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>TOTAL CAJA</td>
                            <td class="text-right font-mono text-emerald">{{ number_format($totCanalIng, 2) }}</td>
                            <td class="text-right font-mono text-rose">{{ number_format($totCanalEgr, 2) }}</td>
                            <td class="text-right font-mono">{{ number_format($totCanalIng - $totCanalEgr, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </td>
        </tr>
    </table>

    <!-- 4. Resumen Agrupado por Categorías -->
    <div class="section-title">2. Resumen Consolidado por Categorías</div>
    <table class="two-col">
        <tr>
            <td style="padding-right: 6px;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Categoría de Ingreso</th>
                            <th class="text-center" style="width: 14%;">Cant.</th>
                            <th class="text-right" style="width: 28%;">Subtotal (Bs.)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($resumen['ingresos_por_categoria'] as $catIng)
                            <tr>
                                <td>{{ $catIng['categoria'] }}</td>
                                <td class="text-center font-mono">{{ $catIng['cantidad'] }}</td>
                                <td class="text-right font-mono font-bold text-emerald">{{ number_format($catIng['total'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center" style="color: #64748b; font-style: italic;">Sin ingresos en el período</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2">TOTAL INGRESOS</td>
                            <td class="text-right font-mono text-emerald">Bs. {{ number_format($resumen['total_ingresos'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </td>
            <td style="padding-left: 6px;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Categoría de Egreso</th>
                            <th class="text-center" style="width: 14%;">Cant.</th>
                            <th class="text-right" style="width: 28%;">Subtotal (Bs.)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($resumen['egresos_por_categoria'] as $catEgr)
                            <tr>
                                <td>{{ $catEgr['categoria'] }}</td>
                                <td class="text-center font-mono">{{ $catEgr['cantidad'] }}</td>
                                <td class="text-right font-mono font-bold text-rose">{{ number_format($catEgr['total'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center" style="color: #64748b; font-style: italic;">Sin egresos en el período</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2">TOTAL EGRESOS</td>
                            <td class="text-right font-mono text-rose">Bs. {{ number_format($resumen['total_egresos'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </td>
        </tr>
    </table>

    <!-- 5. Detalle Completo de Ingresos -->
    <div class="section-title">3. Detalle Completo de Ingresos ({{ $ingresos->count() }} registros)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">#</th>
                <th style="width: 11%;">Fecha</th>
                <th style="width: 18%;">Categoría</th>
                <th style="width: 42%;">Concepto / Detalle</th>
                <th style="width: 11%;">Ref.</th>
                <th style="width: 13%; text-align: right;">Monto (Bs.)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ingresos as $idx => $det)
                <tr>
                    <td class="text-center font-mono">{{ $idx + 1 }}</td>
                    <td class="font-mono">{{ $det->fecha?->format('d/m/Y') }}</td>
                    <td class="font-bold">{{ $det->categoria }}</td>
                    <td>
                        {{ $det->concepto }}
                        @if ($det->observaciones)
                            <div style="font-size: 8px; color: #64748b; font-style: italic; margin-top: 1px;">{{ $det->observaciones }}</div>
                        @endif
                    </td>
                    <td class="font-mono">{{ $det->comprobante_referencia ?: '-' }}</td>
                    <td class="text-right font-mono font-bold text-emerald">{{ number_format((float) $det->monto, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="color: #64748b; font-style: italic; padding: 8px;">No se registraron partidas de ingreso en este período.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="text-right">TOTAL INGRESOS DEL PERÍODO:</td>
                <td class="text-right font-mono text-emerald">Bs. {{ number_format($resumen['total_ingresos'], 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <!-- 6. Detalle Completo de Egresos -->
    <div class="section-title">4. Detalle Completo de Egresos ({{ $egresos->count() }} registros)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">#</th>
                <th style="width: 11%;">Fecha</th>
                <th style="width: 18%;">Categoría</th>
                <th style="width: 42%;">Concepto / Detalle</th>
                <th style="width: 11%;">Ref.</th>
                <th style="width: 13%; text-align: right;">Monto (Bs.)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($egresos as $idx => $det)
                <tr>
                    <td class="text-center font-mono">{{ $idx + 1 }}</td>
                    <td class="font-mono">{{ $det->fecha?->format('d/m/Y') }}</td>
                    <td class="font-bold">{{ $det->categoria }}</td>
                    <td>
                        {{ $det->concepto }}
                        @if ($det->observaciones)
                            <div style="font-size: 8px; color: #64748b; font-style: italic; margin-top: 1px;">{{ $det->observaciones }}</div>
                        @endif
                    </td>
                    <td class="font-mono">{{ $det->comprobante_referencia ?: '-' }}</td>
                    <td class="text-right font-mono font-bold text-rose">{{ number_format((float) $det->monto, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="color: #64748b; font-style: italic; padding: 8px;">No se registraron partidas de egreso en este período.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="text-right">TOTAL EGRESOS DEL PERÍODO:</td>
                <td class="text-right font-mono text-rose">Bs. {{ number_format($resumen['total_egresos'], 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <!-- Resultado Final Consolidado -->
    <table class="data-table" style="width: 50%; margin-left: auto; margin-top: 10px;">
        <tbody>
            <tr>
                <td class="font-bold">Total Ingresos:</td>
                <td class="text-right font-mono font-bold text-emerald">Bs. {{ number_format($resumen['total_ingresos'], 2) }}</td>
            </tr>
            <tr>
                <td class="font-bold">Total Egresos:</td>
                <td class="text-right font-mono font-bold text-rose">- Bs. {{ number_format($resumen['total_egresos'], 2) }}</td>
            </tr>
            <tr style="background-color: {{ $resumen['utilidad_neta'] >= 0 ? '#f5f3ff' : '#fef2f2' }};">
                <td class="font-bold" style="font-size: 10.5px;">UTILIDAD NETA DEL PERÍODO:</td>
                <td class="text-right font-mono font-bold {{ $resumen['utilidad_neta'] >= 0 ? 'text-violet' : 'text-rose' }}" style="font-size: 11px;">
                    Bs. {{ number_format($resumen['utilidad_neta'], 2) }}
                </td>
            </tr>
        </tbody>
    </table>

    @if ($cierre->observaciones)
        <div class="notes-box">
            <strong>Observaciones del Período:</strong> {{ $cierre->observaciones }}
        </div>
    @endif

    <!-- Firmas -->
    <table class="signatures">
        <tr>
            <td class="signature-box">
                <br><br><br>
                <div class="signature-line">
                    <strong>Firma y Sello — Responsable de Caja / Contabilidad</strong><br>
                    {{ $cierre->user->nombre_completo ?? $cierre->user->name ?? 'Responsable' }}
                </div>
            </td>
            <td class="signature-box">
                <br><br><br>
                <div class="signature-line">
                    <strong>Firma y Sello — Administración / Gerencia</strong><br>
                    CLINICA BOLIVIANA AMERICANA
                </div>
            </td>
        </tr>
    </table>

</body>
</html>
