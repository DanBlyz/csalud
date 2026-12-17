<?php

use App\Livewire\Administracion\CategoriasCajaIndex;
use App\Livewire\Caja\CajaIndex;
use App\Models\Caja;
use App\Models\Categoria;
use App\Models\CategoriaCaja;
use App\Models\Institucion;
use App\Models\Paciente;
use App\Models\Pago;
use App\Models\Proforma;
use App\Models\ProformaServicio;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Models\User;
use App\Services\ReportePlanillaConvenioService;
use Database\Seeders\CategoriaCajaSeeder;
use Database\Seeders\PermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->rolAdmin = Rol::firstOrCreate(
        ['nombre' => 'Admin'],
        ['descripcion' => 'Administrador Total']
    );

    $this->rolOperador = Rol::firstOrCreate(
        ['nombre' => 'Operador'],
        ['descripcion' => 'Operador Administrativo']
    );

    (new PermisoSeeder)->run();

    $this->sucursal = Sucursal::create([
        'nombre' => 'Sede Central',
        'ciudad' => 'La Paz',
        'direccion' => 'Av. Principal #100',
        'telefono' => '22001100',
        'es_matriz' => true,
        'activo' => true,
    ]);

    $this->admin = User::factory()->create([
        'rol_id' => $this->rolAdmin->id,
        'sucursal_id' => $this->sucursal->id,
        'activo' => true,
    ]);

    $this->usuarioSoloLectura = User::factory()->create([
        'rol_id' => $this->rolOperador->id,
        'sucursal_id' => $this->sucursal->id,
        'activo' => true,
    ]);
    $this->usuarioSoloLectura->permisos()->sync([105]);

    $this->usuarioSinPermiso = User::factory()->create([
        'rol_id' => $this->rolOperador->id,
        'sucursal_id' => $this->sucursal->id,
        'activo' => true,
    ]);
});

test('autoriza el acceso a Categorías Ingreso/Salida según permisos', function () {
    $this->actingAs($this->admin)
        ->get(route('administracion.categorias-caja'))
        ->assertOk()
        ->assertSee('Categorías Ingreso/Salida');

    $this->actingAs($this->usuarioSoloLectura)
        ->get(route('administracion.categorias-caja'))
        ->assertOk();

    $this->actingAs($this->usuarioSinPermiso)
        ->get(route('administracion.categorias-caja'))
        ->assertForbidden();
});

test('permite crear, editar, filtrar, cambiar estado y eliminar categorías con auditoría', function () {
    $this->actingAs($this->admin);

    // Crear categoría de Ingreso
    Livewire::test(CategoriasCajaIndex::class)
        ->call('abrirModalCrear')
        ->set('tipo', CategoriaCaja::TIPO_INGRESO)
        ->set('nombre', 'Alquiler de Consultorio')
        ->set('descripcion', 'Cobro por uso temporal de consultorio')
        ->set('estado', true)
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSet('modalOpen', false);

    $catIngreso = CategoriaCaja::where('nombre', 'Alquiler de Consultorio')->first();
    expect($catIngreso)->not->toBeNull()
        ->and($catIngreso->tipo)->toBe(CategoriaCaja::TIPO_INGRESO)
        ->and($catIngreso->estado)->toBeTrue()
        ->and($catIngreso->usuario_creador_id)->toBe($this->admin->id);

    // Permite el mismo nombre en tipo distinto (Salida) pero rechaza duplicado en el mismo tipo
    Livewire::test(CategoriasCajaIndex::class)
        ->call('abrirModalCrear')
        ->set('tipo', CategoriaCaja::TIPO_INGRESO)
        ->set('nombre', 'Alquiler de Consultorio')
        ->call('guardar')
        ->assertHasErrors(['nombre']);

    Livewire::test(CategoriasCajaIndex::class)
        ->call('abrirModalCrear')
        ->set('tipo', CategoriaCaja::TIPO_SALIDA)
        ->set('nombre', 'Alquiler de Consultorio')
        ->call('guardar')
        ->assertHasNoErrors();

    // Editar y cambiar estado
    Livewire::test(CategoriasCajaIndex::class)
        ->call('abrirModalEditar', $catIngreso->id)
        ->set('nombre', 'Alquileres Externos')
        ->call('guardar')
        ->assertHasNoErrors();

    $catIngreso->refresh();
    expect($catIngreso->nombre)->toBe('Alquileres Externos')
        ->and($catIngreso->usuario_modificador_id)->toBe($this->admin->id);

    Livewire::test(CategoriasCajaIndex::class)
        ->call('toggleEstado', $catIngreso->id);

    expect($catIngreso->fresh()->estado)->toBeFalse();

    // Eliminar categoría sin movimientos asociados (soft delete con auditoría)
    Livewire::test(CategoriasCajaIndex::class)
        ->call('eliminar', $catIngreso->id);

    $catEliminada = CategoriaCaja::withTrashed()->find($catIngreso->id);
    expect($catEliminada->trashed())->toBeTrue()
        ->and($catEliminada->usuario_eliminador_id)->toBe($this->admin->id);
});

test('bloquea la eliminación de una categoría si tiene movimientos de caja registrados', function () {
    $this->actingAs($this->admin);

    $categoria = CategoriaCaja::factory()->salida()->create([
        'nombre' => 'Compra de Combustible',
        'estado' => true,
    ]);

    $caja = Caja::create([
        'sucursal_id' => $this->sucursal->id,
        'user_id' => $this->admin->id,
        'monto_apertura' => 500.00,
        'fecha_apertura' => now(),
        'estado' => 'Abierta',
    ]);

    Pago::create([
        'caja_id' => $caja->id,
        'proforma_id' => null,
        'tipo_movimiento' => 'Egreso Caja',
        'categoria' => 'Compra de Combustible',
        'tipo_pago' => 'Efectivo',
        'concepto' => 'Recarga ambulancia',
        'monto' => 120.00,
        'user_id' => $this->admin->id,
    ]);

    Livewire::test(CategoriasCajaIndex::class)
        ->call('eliminar', $categoria->id)
        ->assertDispatched('swal');

    expect(CategoriaCaja::find($categoria->id))->not->toBeNull();
});

test('usuario con solo permiso de lectura no puede crear, editar, cambiar estado ni eliminar', function () {
    $this->actingAs($this->usuarioSoloLectura);

    $categoria = CategoriaCaja::factory()->ingreso()->create([
        'nombre' => 'Certificados Especiales',
        'estado' => true,
    ]);

    Livewire::test(CategoriasCajaIndex::class)
        ->call('abrirModalCrear')
        ->assertSet('modalOpen', false)
        ->call('toggleEstado', $categoria->id)
        ->call('eliminar', $categoria->id);

    $categoria->refresh();
    expect($categoria->estado)->toBeTrue()
        ->and($categoria->trashed())->toBeFalse();
});

test('CajaIndex guarda categoria_caja_id en pagos, mantiene vínculo tras renombrar y valida selección', function () {
    (new CategoriaCajaSeeder)->run();

    $catIngreso = CategoriaCaja::factory()->ingreso()->create([
        'nombre' => 'Venta de Recetarios',
        'estado' => true,
    ]);

    $catInactiva = CategoriaCaja::factory()->ingreso()->inactiva()->create([
        'nombre' => 'Ingreso Oculto Inactivo',
    ]);

    $catSalida = CategoriaCaja::factory()->salida()->create([
        'nombre' => 'Mantenimiento Equipos',
        'estado' => true,
    ]);

    $this->actingAs($this->admin);

    Caja::create([
        'sucursal_id' => $this->sucursal->id,
        'user_id' => $this->admin->id,
        'monto_apertura' => 1000.00,
        'fecha_apertura' => now(),
        'estado' => 'Abierta',
    ]);

    // Al abrir modal de Ingreso Extra muestra categorías activas de Ingreso y guarda categoria_caja_id
    Livewire::test(CajaIndex::class)
        ->call('abrirModalMovimiento', 'Ingreso Extra')
        ->assertSee('Venta de Recetarios')
        ->assertDontSee('Ingreso Oculto Inactivo')
        ->assertDontSee('Mantenimiento Equipos')
        ->set('mov_categoria_caja_id', $catIngreso->id)
        ->set('mov_tipo_pago', 'Efectivo')
        ->set('mov_monto', '85.00')
        ->set('mov_concepto', 'Venta de talonarios médicos')
        ->call('guardarMovimiento')
        ->assertHasNoErrors();

    $pagoIngreso = Pago::where('categoria_caja_id', $catIngreso->id)->first();
    expect($pagoIngreso)->not->toBeNull()
        ->and($pagoIngreso->categoria)->toBe('Venta de Recetarios')
        ->and($pagoIngreso->tipo_movimiento)->toBe('Ingreso Extra');

    // Si se renombra la categoría posteriormente, el pago sigue vinculado por ID, muestra el nombre vigente y bloquea su eliminación
    $catIngreso->update(['nombre' => 'Venta de Talonarios y Recetarios']);
    $pagoIngreso->refresh();

    expect($pagoIngreso->nombreCategoria())->toBe('Venta de Talonarios y Recetarios')
        ->and($catIngreso->cantidadMovimientosAsociados())->toBe(1);

    Livewire::test(CategoriasCajaIndex::class)
        ->call('eliminar', $catIngreso->id)
        ->assertDispatched('swal');

    expect(CategoriaCaja::find($catIngreso->id))->not->toBeNull();

    // Rechaza una categoría inactiva
    Livewire::test(CajaIndex::class)
        ->call('abrirModalMovimiento', 'Ingreso Extra')
        ->set('mov_categoria_caja_id', $catInactiva->id)
        ->set('mov_tipo_pago', 'Efectivo')
        ->set('mov_monto', '20.00')
        ->set('mov_concepto', 'Intento categoría inactiva')
        ->call('guardarMovimiento')
        ->assertHasErrors(['mov_categoria_caja_id']);

    // Al cambiar a Salida de Caja actualiza dinámicamente la lista y guarda categoria_caja_id de salida
    Livewire::test(CajaIndex::class)
        ->call('abrirModalMovimiento', 'Ingreso Extra')
        ->call('seleccionarTipoMovimiento', 'Egreso Caja')
        ->assertSee('Mantenimiento Equipos')
        ->assertDontSee('Venta de Talonarios y Recetarios')
        ->set('mov_categoria_caja_id', $catSalida->id)
        ->set('mov_tipo_pago', 'Efectivo')
        ->set('mov_monto', '150.00')
        ->set('mov_concepto', 'Calibración de tensiómetros')
        ->call('guardarMovimiento')
        ->assertHasNoErrors();

    $pagoSalida = Pago::where('categoria_caja_id', $catSalida->id)->first();
    expect($pagoSalida)->not->toBeNull()
        ->and($pagoSalida->categoria)->toBe('Mantenimiento Equipos')
        ->and($pagoSalida->tipo_movimiento)->toBe('Egreso Caja');
});

test('aplica descuento al cobrar proforma, actualiza saldo, reportes PDF y planilla de convenios', function () {
    $this->actingAs($this->admin);

    $institucion = Institucion::create([
        'nombre' => 'Convenio Demo',
        'estado' => true,
    ]);

    $paciente = Paciente::create([
        'nombres' => 'Laura',
        'apellido_paterno' => 'Mendoza',
        'cedula' => '8899001',
        'genero' => 'Femenino',
        'institucion_id' => $institucion->id,
    ]);

    $catServ = Categoria::create(['nombre' => 'Consultas', 'estado' => true]);
    $servicio = Servicio::create([
        'categoria_id' => $catServ->id,
        'nombre' => 'Consulta General',
        'precio_tentativo' => 200.00,
        'estado' => true,
    ]);

    $proforma = Proforma::create([
        'sucursal_id' => $this->sucursal->id,
        'paciente_id' => $paciente->id,
        'tipo_atencion' => 'Ambulatoria',
        'fecha_ingreso' => now(),
        'estado' => 'En Curso',
        'costo_total' => 200.00,
    ]);

    ProformaServicio::create([
        'proforma_id' => $proforma->id,
        'servicio_id' => $servicio->id,
        'costo_final' => 200.00,
    ]);

    $caja = Caja::create([
        'sucursal_id' => $this->sucursal->id,
        'user_id' => $this->admin->id,
        'monto_apertura' => 100.00,
        'fecha_apertura' => now(),
        'estado' => 'Abierta',
    ]);

    // Rechaza descuento mayor al costo total
    Livewire::test(CajaIndex::class)
        ->call('abrirModalCobro', $proforma->id)
        ->set('cobro_descuento', '250.00')
        ->call('procesarCobro')
        ->assertHasErrors(['cobro_descuento']);

    // Aplica descuento de Bs. 40.00 (neto Bs. 160.00) y liquida la proforma
    Livewire::test(CajaIndex::class)
        ->call('abrirModalCobro', $proforma->id)
        ->set('cobro_descuento', '40.00')
        ->assertSet('lineasPago.0.monto', '160.00')
        ->call('procesarCobro')
        ->assertHasNoErrors();

    $proforma->refresh();
    expect((float) $proforma->costo_total)->toBe(200.00)
        ->and((float) $proforma->descuento)->toBe(40.00)
        ->and($proforma->totalNeto())->toBe(160.00)
        ->and($proforma->totalPagado())->toBe(160.00)
        ->and($proforma->saldoPendiente())->toBe(0.00)
        ->and($proforma->estado)->toBe('Pagada')
        ->and($caja->saldoEsperadoEfectivo())->toBe(260.00);

    // Vistas PDF reflejan el descuento y el total neto
    $htmlDetalle = view('pdf.proforma-detalle', [
        'proforma' => $proforma->load(['paciente.institucion', 'sucursal', 'servicios.servicio.categoria', 'consumosExtras', 'despachosFarmacia', 'movimientosInventario', 'pagos.user']),
        'areasConsumosExtras' => [],
        'fechaEmision' => now()->format('d/m/Y H:i'),
    ])->render();
    expect($htmlDetalle)->toContain('Descuento Aplicado')
        ->and($htmlDetalle)->toContain('40.00')
        ->and($htmlDetalle)->toContain('160.00');

    $htmlResumen = view('pdf.proforma-resumen', [
        'proforma' => $proforma,
        'fechaEmision' => now()->format('d/m/Y H:i'),
    ])->render();
    expect($htmlResumen)->toContain('Descuento Aplicado')
        ->and($htmlResumen)->toContain('160.00');

    $htmlRecibo = view('pdf.recibo-caja', [
        'proforma' => $proforma,
        'pagos' => $proforma->pagos,
        'fechaEmision' => now()->format('d/m/Y H:i'),
    ])->render();
    expect($htmlRecibo)->toContain('Descuento Aplicado')
        ->and($htmlRecibo)->toContain('Total Neto a Pagar')
        ->and($htmlRecibo)->toContain('160.00');

    // Planilla de convenios incorpora el descuento en su fila DESCUENTOS y TOTAL A CANCELAR
    $reporteConvenio = app(ReportePlanillaConvenioService::class)->generar(
        $institucion->id,
        now()->month,
        now()->year,
        $this->sucursal->id,
        true
    );

    expect($reporteConvenio['gran_total'])->toBe(200.00)
        ->and($reporteConvenio['gran_descuento'])->toBe(40.00)
        ->and($reporteConvenio['gran_total_a_cancelar'])->toBe(160.00);
});

test('permite liquidar una proforma con descuento del 100 por ciento sin generar pago en efectivo', function () {
    $this->actingAs($this->admin);

    $paciente = Paciente::create([
        'nombres' => 'Carlos',
        'apellido_paterno' => 'Rojas',
        'cedula' => '7766554',
        'genero' => 'Masculino',
    ]);

    $catServ = Categoria::create(['nombre' => 'Consultas', 'estado' => true]);
    $servicio = Servicio::create([
        'categoria_id' => $catServ->id,
        'nombre' => 'Curación Cortesia',
        'precio_tentativo' => 50.00,
        'estado' => true,
    ]);

    $proforma = Proforma::create([
        'sucursal_id' => $this->sucursal->id,
        'paciente_id' => $paciente->id,
        'tipo_atencion' => 'Ambulatoria',
        'fecha_ingreso' => now(),
        'estado' => 'En Curso',
        'costo_total' => 50.00,
    ]);

    ProformaServicio::create([
        'proforma_id' => $proforma->id,
        'servicio_id' => $servicio->id,
        'costo_final' => 50.00,
    ]);

    Caja::create([
        'sucursal_id' => $this->sucursal->id,
        'user_id' => $this->admin->id,
        'monto_apertura' => 0.00,
        'fecha_apertura' => now(),
        'estado' => 'Abierta',
    ]);

    Livewire::test(CajaIndex::class)
        ->call('abrirModalCobro', $proforma->id)
        ->set('cobro_descuento', '50.00')
        ->assertSet('lineasPago.0.monto', '0.00')
        ->call('procesarCobro')
        ->assertHasNoErrors();

    $proforma->refresh();
    expect((float) $proforma->descuento)->toBe(50.00)
        ->and($proforma->totalNeto())->toBe(0.00)
        ->and($proforma->saldoPendiente())->toBe(0.00)
        ->and($proforma->estado)->toBe('Pagada')
        ->and($proforma->pagos()->count())->toBe(0);
});
