<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'nombres',
        'apellido_paterno',
        'apellido_materno',
        'cedula',
        'email',
        'celular',
        'direccion',
        'activo',
        'sucursal_id',
        'rol_id',
        'especialidad_id',
        'password',
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    /**
     * Sucursal a la que pertenece el usuario.
     */
    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    /**
     * Rol asignado al usuario.
     */
    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    /**
     * Especialidad médica (si aplica).
     */
    public function especialidad(): BelongsTo
    {
        return $this->belongsTo(Especialidad::class, 'especialidad_id');
    }

    /**
     * Permisos específicos asignados al usuario.
     */
    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'permiso_usuario', 'user_id', 'permiso_id')
            ->withTimestamps();
    }

    /**
     * Determina si el usuario tiene el rol de Administrador (Superusuario).
     */
    public function esAdmin(): bool
    {
        return $this->rol?->nombre === 'Admin';
    }

    /**
     * Comprueba si el usuario tiene un permiso específico por ID numérico o slug/nombre.
     */
    public function tienePermiso(int|string $permiso): bool
    {
        if ($this->esAdmin()) {
            return true;
        }

        if (is_numeric($permiso)) {
            $permisoId = (int) $permiso;

            // Verificación directa por ID numérico en la tabla pivote
            if ($this->permisos()->where('permisos.id', $permisoId)->exists()) {
                return true;
            }

            // Si es un ID de módulo legado (1 al 10), permitir acceso a la ruta si posee al menos un permiso granular en ese módulo
            return $this->tieneAccesoModuloPorId($permisoId);
        }

        // Verificación estricta por slug/nombre de permiso granular (ej. 'instituciones.gestionar', 'pacientes.crear')
        $aliases = [
            'proformas.evoluciones.ver' => 'proformas.evolucion.ver',
            'proformas.evoluciones.crear' => 'proformas.evolucion.crear',
            'proformas.evoluciones.editar' => 'proformas.evolucion.editar',
            'proformas.evoluciones.eliminar' => 'proformas.evolucion.eliminar',
            'proformas.indicaciones.ver' => 'proformas.indicacion.ver',
            'proformas.indicaciones.crear' => 'proformas.indicacion.crear',
            'proformas.indicaciones.editar' => 'proformas.indicacion.editar',
            'proformas.indicaciones.eliminar' => 'proformas.indicacion.eliminar',
            'proformas.internaciones.ver' => 'proformas.internacion.ver',
            'proformas.internaciones.crear' => 'proformas.internacion.crear',
            'proformas.internaciones.editar' => 'proformas.internacion.editar',
            'proformas.internaciones.eliminar' => 'proformas.internacion.eliminar',
        ];
        $permiso = $aliases[$permiso] ?? $permiso;

        return $this->permisos()->where('permisos.nombre', $permiso)->exists();
    }

    /**
     * Verifica si el usuario tiene acceso a un módulo legado (IDs 1 al 10)
     * mediante la posesión de al menos un permiso granular perteneciente a dicho módulo.
     */
    public function tieneAccesoModuloPorId(int $moduloId): bool
    {
        $rangoModulos = [
            1 => [11, 12, 13, 14, 20, 21, 99, 100, 101, 102, 103, 104], // usuarios y reportes
            2 => [15, 16, 17],             // sucursales
            3 => [18],                     // roles
            4 => [19, 71, 72, 105, 106],   // especialidades, servicios, tipos de solicitud y categorías de caja
            5 => [22, 23, 24, 25, 26],     // pacientes e instituciones
            6 => [6, 27],                  // crear proforma
            7 => array_merge([8], range(27, 46), range(73, 88), range(94, 96)), // proformas
            8 => [8, 39, 40],              // recetas
            9 => array_merge(range(47, 59), range(89, 93), range(97, 98)), // farmacia
            10 => range(60, 70),           // caja
        ];

        if (! isset($rangoModulos[$moduloId])) {
            return false;
        }

        return $this->permisos()->whereIn('permisos.id', $rangoModulos[$moduloId])->exists();
    }

    /**
     * Comprueba si el usuario tiene al menos uno de los permisos dados.
     *
     * @param  array<int|string>  $permisos
     */
    public function tieneAlgunPermiso(array $permisos): bool
    {
        if ($this->esAdmin()) {
            return true;
        }

        foreach ($permisos as $permiso) {
            if ($this->tienePermiso($permiso)) {
                return true;
            }
        }

        return false;
    }

    public function proformasAtendidas(): BelongsToMany
    {
        return $this->belongsToMany(Proforma::class, 'proforma_medicos', 'medico_id', 'proforma_id')
            ->withTimestamps();
    }

    public function recetas(): HasMany
    {
        return $this->hasMany(Receta::class, 'user_id');
    }

    public function pagosRegistrados(): HasMany
    {
        return $this->hasMany(Pago::class, 'user_id');
    }

    public function pagosHonorariosRecibidos(): HasMany
    {
        return $this->hasMany(ProformaPagoMedico::class, 'medico_id');
    }

    public function movimientosInventario(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'user_id');
    }

    /**
     * Nombre completo formateado del usuario.
     */
    protected function nombreCompleto(): Attribute
    {
        return Attribute::make(
            get: fn (): string => trim("{$this->nombres} {$this->apellido_paterno} {$this->apellido_materno}") ?: ($this->name ?? '')
        );
    }
}
