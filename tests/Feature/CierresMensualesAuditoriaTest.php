<?php

use App\Livewire\Caja\CierresIndex;
use App\Models\Caja;
use App\Models\CategoriaCaja;
use App\Models\CierreMensual;
use App\Models\Institucion;
use App\Models\Lote;
use App\Models\Marca;
use App\Models\Paciente;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Proforma;
use App\Models\ProformaPagoMedico;
use App\Models\ReintegroInstitucion;
use App\Models\ReintegroInstitucionDetalle;
use App\Models\Rol;
use App\Models\Seccion;
use App\Models\Sucursal;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\PermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->rolAdmin = Rol::firstOrCreate(
        ['nombre' => 'Admin'],
        ['descripcion' => 'Administrador Total']
    );

    $this->rolCajero = Rol::firstOrCreate(
        ['nombre' => 'Cajero'],
        ['descripcion' => 'Encargado de Caja y Cobros']
    );

    (new PermisoSeeder)->run();

    $this->sucursal = Sucursal::create([
        'nombre' => 'Sede Central La Paz',
        'ciudad' => 'La Paz',
        'direccion' => 'Av. 6 de Agosto #1234',
        'telefono' => '22445566',
        'es_matriz' => true,
        'activo' => true,
    ]);

    $this->seccionPrincipal = Seccion::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Farmacia Central',
        'es_almacen_principal' => true,
        'activo' => true,
    ]);

    $this->cajero = User::factory()->create([
        'rol_id' => $this->rolCajero->id,
        'sucursal_id' => $this->sucursal->id,
        'activo' => true,
    ]);
    $this->cajero->permisos()->sync(array_merge([10], range(60, 70)));

    $this->medico = User::factory()->create([
        'rol_id' => $this->rolCajero->id,
        'sucursal_id' => $this->sucursal->id,
        'activo' => true,
    ]);

    $this->usuarioSinPermiso = User::factory()->create([
        'rol_id' => $this->rolCajero->id,
        'sucursal_id' => $this->sucursal->id,
        'activo' => true,
    ]);

    $this->paciente = Paciente::create([
        'nombres' => 'Lucia',
        'apellido_paterno' => 'Paredes',
        'apellido_materno' => 'Vega',
        'cedula' => '8877665',
        'fecha_nacimiento' => '1992-03-10',
        'celular' => '70011223',
        'activo' => true,
    ]);

    $this->caja = Caja::create([
        'sucursal_id' => $this->sucursal->id,
        'user_id' => $this->cajero->id,
        'monto_apertura' => 200.00,
        'fecha_apertura' => Carbon::create(2026, 12, 1, 8, 0, 0),
        'estado' => 'Abierta',
    ]);
});

test('al aperturar un cierre mensual siempre fuerza el mes completo y sincronizar corrige fechas desfasadas en borrador', function () {
    $this->actingAs($this->cajero);

    // Aunque alguien intente inyectar fechas de noviembre al crear diciembre, el servidor impone 01/12 al 31/12
    Livewire::test(CierresIndex::class)
        ->call('abrirModalCrear')
        ->set('nuevo_anio', 2026)
        ->set('nuevo_mes', 12)
        ->set('nuevo_fecha_inicio', '2026-11-01')
        ->set('nuevo_fecha_fin', '2026-11-30')
        ->call('crearCierre');

    $cierre = CierreMensual::where('anio', 2026)->where('mes', 12)->first();
    expect($cierre)->not->toBeNull()
        ->and($cierre->fecha_inicio->toDateString())->toBe('2026-12-01')
        ->and($cierre->fecha_fin->toDateString())->toBe('2026-12-31');

    // Simular cierre Borrador existente con fechas desfasadas (como ocurrió antes de la corrección)
    $cierre->update([
        'fecha_inicio' => '2026-11-01',
        'fecha_fin' => '2026-11-30',
    ]);

    // Crear un pago en diciembre 2026
    $pagoDic = Pago::create([
        'caja_id' => $this->caja->id,
        'tipo_movimiento' => 'Ingreso Extra',
        'categoria' => 'Certificados',
        'concepto' => 'Certificado médico diciembre',
        'monto' => 150.00,
        'tipo_pago' => 'Efectivo',
        'user_id' => $this->cajero->id,
    ]);
    $pagoDic->forceFill([
        'created_at' => Carbon::create(2026, 12, 10, 10, 0, 0),
        'updated_at' => Carbon::create(2026, 12, 10, 10, 0, 0),
    ])->saveQuietly();

    Livewire::test(CierresIndex::class)
        ->call('verCierre', $cierre->id)
        ->call('sincronizarAutomaticos');

    $cierre->refresh();
    expect($cierre->fecha_inicio->toDateString())->toBe('2026-12-01')
        ->and($cierre->fecha_fin->toDateString())->toBe('2026-12-31')
        ->and((float) $cierre->total_ingresos)->toBe(150.00)
        ->and((float) $cierre->utilidad_neta)->toBe(150.00);
});

test('consolida ingresos, descuentos, categorias dinamicas, lotes sin fecha_compra, excluye reintegros y evita doble conteo de honorarios', function () {
    $this->actingAs($this->cajero);

    $catIngreso = CategoriaCaja::create([
        'nombre' => 'Certificados Especiales',
        'tipo' => 'Ingreso',
        'activo' => true,
    ]);

    $catEgreso = CategoriaCaja::create([
        'nombre' => 'Honorario Médico',
        'tipo' => 'Egreso',
        'activo' => true,
    ]);

    // 1. Proforma pagada con descuento (Bruto 1000 - Descuento 150 = Neto 850)
    $proformaPagada = Proforma::create([
        'sucursal_id' => $this->sucursal->id,
        'paciente_id' => $this->paciente->id,
        'tipo_atencion' => 'Ambulatoria',
        'fecha_ingreso' => Carbon::create(2026, 12, 5, 9, 0, 0),
        'fecha_salida' => Carbon::create(2026, 12, 5, 11, 0, 0),
        'costo_total' => 1000.00,
        'descuento' => 150.00,
        'estado' => 'Pagada',
    ]);

    $pagoProforma = Pago::create([
        'proforma_id' => $proformaPagada->id,
        'caja_id' => $this->caja->id,
        'tipo_movimiento' => 'Ingreso Proforma',
        'categoria' => 'Cobro Proforma',
        'concepto' => 'Cobro de Proforma #'.$proformaPagada->id,
        'monto' => 850.00,
        'tipo_pago' => 'QR',
        'user_id' => $this->cajero->id,
    ]);
    $pagoProforma->forceFill([
        'created_at' => Carbon::create(2026, 12, 5, 11, 0, 0),
        'updated_at' => Carbon::create(2026, 12, 5, 11, 0, 0),
    ])->saveQuietly();

    // 2. Proforma pendiente del mes (En Curso: Bruto 300 - Descuento 50 = Saldo pendiente 250)
    Proforma::create([
        'sucursal_id' => $this->sucursal->id,
        'paciente_id' => $this->paciente->id,
        'tipo_atencion' => 'Ambulatoria',
        'fecha_ingreso' => Carbon::create(2026, 12, 12, 9, 0, 0),
        'costo_total' => 300.00,
        'descuento' => 50.00,
        'estado' => 'En Curso',
    ]);

    // 3. Ingreso Extra con CategoriaCaja FK
    $pagoExtra = Pago::create([
        'caja_id' => $this->caja->id,
        'categoria_caja_id' => $catIngreso->id,
        'tipo_movimiento' => 'Ingreso Extra',
        'categoria' => $catIngreso->nombre,
        'concepto' => 'Emisión certificado salud',
        'monto' => 100.00,
        'tipo_pago' => 'Efectivo',
        'user_id' => $this->cajero->id,
    ]);
    $pagoExtra->forceFill([
        'created_at' => Carbon::create(2026, 12, 6, 10, 0, 0),
        'updated_at' => Carbon::create(2026, 12, 6, 10, 0, 0),
    ])->saveQuietly();

    // 4. Honorario médico pagado por Caja (tiene pago_id -> NO debe duplicarse!)
    $pagoEgresoHonorario = Pago::create([
        'proforma_id' => $proformaPagada->id,
        'caja_id' => $this->caja->id,
        'categoria_caja_id' => $catEgreso->id,
        'tipo_movimiento' => 'Egreso Caja',
        'categoria' => $catEgreso->nombre,
        'concepto' => 'Pago honorario cirujano desde caja',
        'monto' => 200.00,
        'tipo_pago' => 'Efectivo',
        'user_id' => $this->cajero->id,
    ]);
    $pagoEgresoHonorario->forceFill([
        'created_at' => Carbon::create(2026, 12, 6, 12, 0, 0),
        'updated_at' => Carbon::create(2026, 12, 6, 12, 0, 0),
    ])->saveQuietly();

    ProformaPagoMedico::create([
        'proforma_id' => $proformaPagada->id,
        'caja_id' => $this->caja->id,
        'pago_id' => $pagoEgresoHonorario->id,
        'medico_id' => $this->medico->id,
        'monto' => 200.00,
        'tipo_pago' => 'Efectivo',
        'fecha_pago' => '2026-12-06',
        'user_id' => $this->cajero->id,
    ]);

    // 5. Honorario médico directo (pago_id = null -> SÍ debe importarse)
    ProformaPagoMedico::create([
        'proforma_id' => $proformaPagada->id,
        'caja_id' => null,
        'pago_id' => null,
        'medico_id' => $this->medico->id,
        'monto' => 120.00,
        'tipo_pago' => 'Transferencia',
        'fecha_pago' => '2026-12-08',
        'user_id' => $this->cajero->id,
    ]);

    // 6. Lotes de farmacia
    $marca = Marca::create(['nombre' => 'Lab Prueba']);
    $producto = Producto::create([
        'marca_id' => $marca->id,
        'nombre' => 'Amoxicilina 500mg',
        'unidad_medida' => 'Tableta',
        'ultimo_precio_venta' => 5.00,
        'stock_minimo' => 10,
    ]);

    // 6a. Lote comprado con fecha_compra en diciembre (10 * 10.00 = 100.00 -> SÍ)
    Lote::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $producto->id,
        'codigo_lote' => 'LOT-DIC-01',
        'cantidad_ingresada' => 10,
        'cantidad_actual' => 10,
        'fecha_vencimiento' => '2027-12-31',
        'precio_compra' => 10.00,
        'precio_venta' => 15.00,
        'fecha_compra' => '2026-12-09',
    ]);

    // 6b. Lote comprado con fecha_compra NULL pero created_at en diciembre (5 * 20.00 = 100.00 -> SÍ)
    $loteSinFecha = Lote::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $producto->id,
        'codigo_lote' => 'LOT-DIC-NULL',
        'cantidad_ingresada' => 5,
        'cantidad_actual' => 5,
        'fecha_vencimiento' => '2027-12-31',
        'precio_compra' => 20.00,
        'precio_venta' => 25.00,
        'fecha_compra' => null,
    ]);
    $loteSinFecha->forceFill([
        'created_at' => Carbon::create(2026, 12, 11, 15, 0, 0),
        'updated_at' => Carbon::create(2026, 12, 11, 15, 0, 0),
    ])->saveQuietly();

    // 6c. Lote proveniente de Reintegro por Institución (reposición sin costo -> NO debe sumarse como egreso)
    $institucion = Institucion::create([
        'nombre' => 'Convenio Minera Sur',
        'estado' => true,
    ]);
    $loteReintegro = Lote::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $producto->id,
        'codigo_lote' => 'LOT-REINT-01',
        'cantidad_ingresada' => 20,
        'cantidad_actual' => 20,
        'fecha_vencimiento' => '2027-12-31',
        'precio_compra' => 10.00,
        'precio_venta' => 15.00,
        'fecha_compra' => '2026-12-14',
    ]);
    $reintegro = ReintegroInstitucion::create([
        'sucursal_id' => $this->sucursal->id,
        'institucion_id' => $institucion->id,
        'seccion_destino_id' => $this->seccionPrincipal->id,
        'codigo' => 'RI-2026-0001',
        'fecha_reintegro' => '2026-12-14',
        'persona_entrega' => 'Delegado Convenio',
        'total_unidades' => 20,
        'monto_total_descontado' => 300.00,
    ]);
    ReintegroInstitucionDetalle::create([
        'reintegro_institucion_id' => $reintegro->id,
        'producto_id' => $producto->id,
        'lote_id' => $loteReintegro->id,
        'seccion_id' => $this->seccionPrincipal->id,
        'codigo_lote' => 'LOT-REINT-01',
        'fecha_vencimiento' => '2027-12-31',
        'cantidad_usada_institucion' => 20,
        'cantidad_reintegrada' => 20,
        'precio_compra' => 10.00,
        'precio_venta' => 15.00,
    ]);

    // Ejecutar creación del cierre mensual de Diciembre 2026
    Livewire::test(CierresIndex::class)
        ->call('abrirModalCrear')
        ->set('nuevo_anio', 2026)
        ->set('nuevo_mes', 12)
        ->call('crearCierre');

    $cierre = CierreMensual::with('detalles')->where('anio', 2026)->where('mes', 12)->firstOrFail();

    // Ingresos esperados: 850 (Proforma) + 100 (Ingreso Extra) = 950.00
    // Egresos esperados: 200 (Honorario Caja, sin duplicar) + 120 (Honorario directo) + 100 (Lote fecha) + 100 (Lote sin fecha) = 520.00
    // (El lote de reintegro de 200.00 NO se incluye)
    // Utilidad Neta esperada: 950.00 - 520.00 = 430.00
    expect((float) $cierre->total_ingresos)->toBe(950.00)
        ->and((float) $cierre->total_egresos)->toBe(520.00)
        ->and((float) $cierre->utilidad_neta)->toBe(430.00);

    // Verificar nota de descuento en el detalle del cobro de proforma
    $detalleProforma = $cierre->detalles->firstWhere('categoria', 'Cobro Proforma');
    expect($detalleProforma)->not->toBeNull()
        ->and($detalleProforma->observaciones)->toContain('Proforma con descuento aplicado: Bs. 150.00');

    // Verificar nombre dinámico de CategoriaCaja en ingreso extra
    $detalleExtra = $cierre->detalles->firstWhere('categoria', 'Certificados Especiales');
    expect($detalleExtra)->not->toBeNull()
        ->and((float) $detalleExtra->monto)->toBe(100.00);

    // Verificar resumenFinancieroPeriodo()
    $resumen = $cierre->resumenFinancieroPeriodo();
    expect($resumen['proformas_cobradas_count'])->toBe(1)
        ->and($resumen['proformas_bruto'])->toBe(1000.00)
        ->and($resumen['proformas_descuentos'])->toBe(150.00)
        ->and($resumen['proformas_neto'])->toBe(850.00)
        ->and($resumen['proformas_cobrado_mes'])->toBe(850.00)
        ->and($resumen['proformas_pendientes_count'])->toBe(1)
        ->and($resumen['proformas_saldo_pendiente'])->toBe(250.00)
        ->and($resumen['por_metodo_pago']['QR']['ingresos'])->toBe(850.00)
        ->and($resumen['por_metodo_pago']['Efectivo']['ingresos'])->toBe(100.00)
        ->and($resumen['por_metodo_pago']['Efectivo']['egresos'])->toBe(200.00)
        ->and($resumen['egresos_clinicos'])->toBe(520.00)
        ->and($resumen['egresos_operativos'])->toBe(0.00);
});

test('genera el reporte pdf del cierre mensual solo para usuarios autorizados y renderiza los datos completos', function () {
    $cierre = CierreMensual::create([
        'sucursal_id' => $this->sucursal->id,
        'anio' => 2026,
        'mes' => 12,
        'fecha_inicio' => '2026-12-01',
        'fecha_fin' => '2026-12-31',
        'total_ingresos' => 1200.00,
        'total_egresos' => 350.00,
        'utilidad_neta' => 850.00,
        'estado' => 'Borrador',
        'observaciones' => 'Balance de auditoría mensual',
        'user_id' => $this->cajero->id,
    ]);

    // Usuario sin permiso -> 403
    $this->actingAs($this->usuarioSinPermiso)
        ->get(route('caja.cierres.pdf', $cierre->id))
        ->assertForbidden();

    // Usuario con permiso -> 200 PDF
    $response = $this->actingAs($this->cajero)
        ->get(route('caja.cierres.pdf', $cierre->id));

    $response->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    // Verificar contenido HTML del template del PDF
    $cierre->load(['sucursal', 'user', 'detalles']);
    $html = view('pdf.cierre-mensual', [
        'cierre' => $cierre,
        'resumen' => $cierre->resumenFinancieroPeriodo(),
        'ingresos' => $cierre->detalles->where('tipo', 'Ingreso')->values(),
        'egresos' => $cierre->detalles->where('tipo', 'Egreso')->values(),
        'fechaEmision' => now()->format('d/m/Y H:i'),
    ])->render();

    expect($html)->toContain('CIERRE MENSUAL DE CAJA')
        ->and($html)->toContain('Diciembre 2026')
        ->and($html)->toContain('Conciliación de Proformas, Descuentos y Canales de Pago')
        ->and($html)->toContain('Método de Pago (Caja)')
        ->and($html)->toContain('UTILIDAD NETA DEL PERÍODO')
        ->and($html)->toContain('Balance de auditoría mensual');
});

test('valida que las partidas manuales correspondan a fechas dentro del mes del cierre', function () {
    $this->actingAs($this->cajero);

    $cierre = CierreMensual::create([
        'sucursal_id' => $this->sucursal->id,
        'anio' => 2026,
        'mes' => 12,
        'fecha_inicio' => '2026-12-01',
        'fecha_fin' => '2026-12-31',
        'total_ingresos' => 0.00,
        'total_egresos' => 0.00,
        'utilidad_neta' => 0.00,
        'estado' => 'Borrador',
        'user_id' => $this->cajero->id,
    ]);

    Livewire::test(CierresIndex::class)
        ->call('verCierre', $cierre->id)
        ->call('abrirModalPartida', 'Egreso')
        ->set('partida_categoria', 'Servicio Básico')
        ->set('partida_concepto', 'Factura fuera de mes')
        ->set('partida_monto', '90.00')
        ->set('partida_fecha', '2026-11-28')
        ->call('guardarPartida')
        ->assertHasErrors(['partida_fecha']);
});
