<?php

namespace App\Models;

use App\Traits\Auditable;
use Carbon\Carbon;
use Database\Factories\CierreMensualFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CierreMensual extends Model
{
    /** @use HasFactory<CierreMensualFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $table = 'cierres_mensuales';

    protected $fillable = [
        'sucursal_id',
        'anio',
        'mes',
        'fecha_inicio',
        'fecha_fin',
        'total_ingresos',
        'total_egresos',
        'utilidad_neta',
        'estado',
        'observaciones',
        'user_id',
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'total_ingresos' => 'decimal:2',
            'total_egresos' => 'decimal:2',
            'utilidad_neta' => 'decimal:2',
        ];
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(CierreDetalle::class, 'cierre_mensual_id');
    }

    public function ingresos(): HasMany
    {
        return $this->hasMany(CierreDetalle::class, 'cierre_mensual_id')->where('tipo', 'Ingreso');
    }

    public function egresos(): HasMany
    {
        return $this->hasMany(CierreDetalle::class, 'cierre_mensual_id')->where('tipo', 'Egreso');
    }

    /**
     * Recalcula los totales consolidados a partir de los detalles registrados.
     */
    public function recalcularTotales(): void
    {
        $this->total_ingresos = (float) $this->ingresos()->sum('monto');
        $this->total_egresos = (float) $this->egresos()->sum('monto');
        $this->utilidad_neta = $this->total_ingresos - $this->total_egresos;
        $this->saveQuietly();
    }

    /**
     * Retorna el nombre en texto del mes del cierre.
     */
    public function getNombreMesAttribute(): string
    {
        $meses = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];

        return $meses[(int) $this->mes] ?? 'Mes '.$this->mes;
    }

    /**
     * Consolida el resumen financiero integral del período: balance por categorías,
     * desglose por método de pago en caja y conciliación de proformas (bruto, descuentos, neto y saldo pendiente).
     *
     * @return array<string, mixed>
     */
    public function resumenFinancieroPeriodo(): array
    {
        $inicio = Carbon::parse($this->fecha_inicio)->startOfDay();
        $fin = Carbon::parse($this->fecha_fin)->endOfDay();
        $sucursalId = $this->sucursal_id;

        $detalles = $this->relationLoaded('detalles')
            ? $this->detalles
            : $this->detalles()->orderBy('fecha', 'asc')->orderBy('id', 'asc')->get();

        $ingresos = $detalles->where('tipo', 'Ingreso');
        $egresos = $detalles->where('tipo', 'Egreso');

        $ingresosPorCategoria = $ingresos
            ->groupBy('categoria')
            ->map(fn ($items, $cat): array => [
                'categoria' => (string) $cat,
                'cantidad' => $items->count(),
                'total' => round((float) $items->sum('monto'), 2),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();

        $egresosPorCategoria = $egresos
            ->groupBy('categoria')
            ->map(fn ($items, $cat): array => [
                'categoria' => (string) $cat,
                'cantidad' => $items->count(),
                'total' => round((float) $items->sum('monto'), 2),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();

        $categoriasClinicas = ['Honorario Médico', 'Honorario', 'Compra Farmacia'];
        $egresosClinicos = round((float) $egresos->filter(
            fn (CierreDetalle $d): bool => in_array($d->categoria, $categoriasClinicas, true)
                || in_array($d->origen_tipo, [ProformaPagoMedico::class, Lote::class], true)
        )->sum('monto'), 2);
        $egresosOperativos = round((float) $egresos->sum('monto') - $egresosClinicos, 2);

        // Desglose por método de pago de los movimientos de caja en el período
        $pagosPeriodoQuery = Pago::whereBetween('created_at', [$inicio, $fin]);
        if ($sucursalId) {
            $pagosPeriodoQuery->where(function ($q) use ($sucursalId): void {
                $q->whereHas('caja', fn ($c) => $c->where('sucursal_id', $sucursalId))
                    ->orWhereHas('proforma', fn ($p) => $p->where('sucursal_id', $sucursalId));
            });
        }
        $pagosPeriodo = $pagosPeriodoQuery->get();

        $porMetodo = [];
        foreach (['Efectivo', 'QR', 'Transferencia'] as $metodo) {
            $ingM = round((float) $pagosPeriodo->where('tipo_movimiento', '!=', 'Egreso Caja')->where('tipo_pago', $metodo)->sum('monto'), 2);
            $egrM = round((float) $pagosPeriodo->where('tipo_movimiento', 'Egreso Caja')->where('tipo_pago', $metodo)->sum('monto'), 2);
            $porMetodo[$metodo] = [
                'ingresos' => $ingM,
                'egresos' => $egrM,
                'neto' => round($ingM - $egrM, 2),
            ];
        }

        // Conciliación de Proformas y Descuentos del Período
        $proformasPagadasIds = $pagosPeriodo
            ->where('tipo_movimiento', 'Ingreso Proforma')
            ->pluck('proforma_id')
            ->filter()
            ->unique()
            ->values();

        $proformasDelPeriodo = Proforma::query()
            ->where('estado', '!=', 'Anulada')
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->where(function ($q) use ($proformasPagadasIds, $inicio, $fin): void {
                if ($proformasPagadasIds->isNotEmpty()) {
                    $q->whereIn('id', $proformasPagadasIds)
                        ->orWhere(function ($sub) use ($inicio, $fin): void {
                            $sub->where('estado', 'Pagada')
                                ->whereBetween('fecha_salida', [$inicio, $fin]);
                        });
                } else {
                    $q->where('estado', 'Pagada')
                        ->whereBetween('fecha_salida', [$inicio, $fin]);
                }
            })
            ->with('pagos')
            ->get();

        $proformasIngresadasMes = Proforma::query()
            ->where('estado', '!=', 'Anulada')
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->whereBetween('fecha_ingreso', [$inicio, $fin])
            ->with('pagos')
            ->get();

        $proformasPendientesMes = $proformasIngresadasMes->filter(fn (Proforma $p): bool => $p->saldoPendiente() > 0.01);

        $proformasBruto = round((float) $proformasDelPeriodo->sum('costo_total'), 2);
        $proformasDescuentos = round((float) $proformasDelPeriodo->sum('descuento'), 2);
        $proformasNeto = round(max(0.00, $proformasBruto - $proformasDescuentos), 2);
        $proformasCobradoMes = round((float) $pagosPeriodo->where('tipo_movimiento', 'Ingreso Proforma')->sum('monto'), 2);

        return [
            'total_ingresos' => round((float) $ingresos->sum('monto'), 2),
            'total_egresos' => round((float) $egresos->sum('monto'), 2),
            'utilidad_neta' => round((float) $ingresos->sum('monto') - (float) $egresos->sum('monto'), 2),
            'egresos_clinicos' => $egresosClinicos,
            'egresos_operativos' => max(0.00, $egresosOperativos),
            'ingresos_por_categoria' => $ingresosPorCategoria,
            'egresos_por_categoria' => $egresosPorCategoria,
            'por_metodo_pago' => $porMetodo,
            'proformas_cobradas_count' => $proformasDelPeriodo->count(),
            'proformas_bruto' => $proformasBruto,
            'proformas_descuentos' => $proformasDescuentos,
            'proformas_neto' => $proformasNeto,
            'proformas_cobrado_mes' => $proformasCobradoMes,
            'proformas_pendientes_count' => $proformasPendientesMes->count(),
            'proformas_saldo_pendiente' => round((float) $proformasPendientesMes->sum(fn (Proforma $p): float => $p->saldoPendiente()), 2),
        ];
    }
}
