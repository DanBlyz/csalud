<?php

namespace App\Http\Controllers;

use App\Models\Caja;
use App\Models\CierreMensual;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class CajaPdfController extends Controller
{
    /**
     * Genera e imprime el Acta de Cierre y Arqueo de Caja en PDF.
     */
    public function actaCierre(Caja $caja): Response
    {
        $caja->load(['sucursal', 'user', 'pagos.user', 'pagos.categoriaCaja']);

        $pdf = Pdf::loadView('pdf.cierre-caja', [
            'caja' => $caja,
            'fechaEmision' => now()->format('d/m/Y H:i'),
        ])->setPaper('letter', 'portrait');

        return $pdf->stream("acta-cierre-caja-{$caja->id}.pdf");
    }

    /**
     * Genera e imprime el Reporte Detallado de Cierre Mensual y Utilidades en PDF.
     */
    public function cierreMensual(CierreMensual $cierre): Response
    {
        if (! Auth::user()?->tieneAlgunPermiso(['cobro-caja', 'caja.cierres.ver', 'caja.cierres.crear', 'caja.cierres.finalizar'])) {
            abort(403, 'No cuenta con los permisos necesarios para imprimir este cierre mensual.');
        }

        $cierre->load([
            'sucursal',
            'user',
            'detalles' => fn ($q) => $q->orderBy('fecha', 'asc')->orderBy('id', 'asc'),
        ]);

        $resumen = $cierre->resumenFinancieroPeriodo();

        $pdf = Pdf::loadView('pdf.cierre-mensual', [
            'cierre' => $cierre,
            'resumen' => $resumen,
            'ingresos' => $cierre->detalles->where('tipo', 'Ingreso')->values(),
            'egresos' => $cierre->detalles->where('tipo', 'Egreso')->values(),
            'fechaEmision' => now()->format('d/m/Y H:i'),
        ])->setPaper('letter', 'portrait');

        $mesPad = str_pad((string) $cierre->mes, 2, '0', STR_PAD_LEFT);

        return $pdf->stream("cierre-mensual-{$cierre->anio}-{$mesPad}.pdf");
    }
}
