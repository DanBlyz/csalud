<?php

use App\Livewire\Administracion\ReportesIndex;
use App\Livewire\Caja\CajaIndex;
use App\Livewire\Caja\CierresIndex;
use App\Livewire\Farmacia\DespachosIndex;
use App\Livewire\Proformas\ProformaDetalle;
use App\Models\Paciente;
use App\Models\Proforma;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\User;
use Database\Seeders\PermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $rolAdmin = Rol::firstOrCreate(
        ['nombre' => 'Admin'],
        ['descripcion' => 'Administrador Total']
    );

    (new PermisoSeeder)->run();

    $this->sucursal = Sucursal::create([
        'nombre' => 'Sede Central',
        'ciudad' => 'La Paz',
        'direccion' => 'Av. Principal #100',
        'telefono' => '22001122',
        'estado' => true,
    ]);

    $this->admin = User::factory()->create([
        'rol_id' => $rolAdmin->id,
        'sucursal_id' => $this->sucursal->id,
        'activo' => true,
    ]);
});

test('CajaIndex no expone una propiedad inexistente page en url y usa replaceState para pestañas y busqueda', function () {
    $this->actingAs($this->admin);

    $component = Livewire::test(CajaIndex::class)
        ->assertStatus(200);

    $urlEffects = $component->effects['url'] ?? [];

    expect($urlEffects)
        ->not->toHaveKey('page')
        ->toHaveKey('activeTab')
        ->toHaveKey('search');

    expect($urlEffects['activeTab']['use'])->toBe('replace');
    expect($urlEffects['search']['use'])->toBe('replace');

    // Cambiar de pestañas y paginar no debe producir errores de propiedad inexistente
    $component
        ->call('cambiarTab', 'pagadas')
        ->assertSet('activeTab', 'pagadas')
        ->call('cambiarTab', 'movimientos')
        ->assertSet('activeTab', 'movimientos')
        ->call('cambiarTab', 'arqueo')
        ->assertSet('activeTab', 'arqueo')
        ->set('search', 'prueba')
        ->set('perPage', 25)
        ->assertStatus(200);
});

test('CierresIndex no expone una propiedad inexistente page en url, usa replaceState y respeta filtroAnio desde URL', function () {
    $this->actingAs($this->admin);

    $component = Livewire::withQueryParams(['filtroAnio' => 2025])
        ->test(CierresIndex::class)
        ->assertStatus(200)
        ->assertSet('filtroAnio', 2025);

    $urlEffects = $component->effects['url'] ?? [];

    expect($urlEffects)
        ->not->toHaveKey('page')
        ->toHaveKey('search')
        ->toHaveKey('filtroAnio')
        ->toHaveKey('filtroEstado');

    expect($urlEffects['search']['use'])->toBe('replace');
    expect($urlEffects['filtroAnio']['use'])->toBe('replace');
    expect($urlEffects['filtroEstado']['use'])->toBe('replace');
});

test('ReportesIndex usa replaceState para reporteActivo sin bloquear el boton atras del navegador', function () {
    $this->actingAs($this->admin);

    $component = Livewire::test(ReportesIndex::class)
        ->assertStatus(200);

    $urlEffects = $component->effects['url'] ?? [];

    expect($urlEffects)->toHaveKey('reporteActivo');
    expect($urlEffects['reporteActivo']['use'])->toBe('replace');

    $component
        ->call('cambiarTipoReporte', 'pacientes')
        ->assertSet('reporteActivo', 'pacientes')
        ->call('cambiarTipoReporte', 'convenios')
        ->assertSet('reporteActivo', 'convenios')
        ->assertStatus(200);
});

test('ProformaDetalle soporta limpiar temporalmente inputs numericos live sin error de propiedad no inicializada', function () {
    $this->actingAs($this->admin);

    $paciente = Paciente::create([
        'nombres' => 'Ana',
        'apellido_paterno' => 'Flores',
        'apellido_materno' => 'Quispe',
        'cedula' => '7654321',
        'fecha_nacimiento' => '1992-08-10',
        'celular' => '70011223',
        'activo' => true,
    ]);

    $proforma = Proforma::create([
        'paciente_id' => $paciente->id,
        'sucursal_id' => $this->sucursal->id,
        'tipo_atencion' => 'Internacion',
        'fecha_ingreso' => now(),
        'estado' => 'En Curso',
        'costo_total' => 0,
    ]);

    Livewire::test(ProformaDetalle::class, ['proforma' => $proforma])
        ->assertStatus(200)
        ->set('consumo_cantidad', '')
        ->assertSet('consumo_cantidad', '')
        ->set('despacho_extra_cantidad', '')
        ->assertSet('despacho_extra_cantidad', '')
        ->set('cir_medicamento_cantidad', '')
        ->assertSet('cir_medicamento_cantidad', '')
        ->assertStatus(200);
});

test('DespachosIndex soporta limpiar temporalmente inputs numericos live sin error de propiedad no inicializada', function () {
    $this->actingAs($this->admin);

    Livewire::test(DespachosIndex::class)
        ->assertStatus(200)
        ->set('extra_cantidad', '')
        ->assertSet('extra_cantidad', '')
        ->set('receta_nuevo_cantidad', '')
        ->assertSet('receta_nuevo_cantidad', '')
        ->set('extra_directo_cantidad', '')
        ->assertSet('extra_directo_cantidad', '')
        ->assertStatus(200);
});
