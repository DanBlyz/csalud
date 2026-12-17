<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CategoriaCaja extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    public const TIPO_INGRESO = 'Ingreso';

    public const TIPO_SALIDA = 'Salida';

    protected $table = 'categorias_caja';

    protected $fillable = [
        'nombre',
        'tipo',
        'descripcion',
        'estado',
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => 'boolean',
        ];
    }

    /**
     * Filtra categorías activas.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('estado', true);
    }

    /**
     * Filtra categorías por tipo (Ingreso o Salida).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePorTipo(Builder $query, string $tipo): Builder
    {
        return $query->where('tipo', $tipo);
    }

    /**
     * Traduce el tipo de movimiento de caja ('Ingreso Extra' | 'Egreso Caja') al tipo de categoría ('Ingreso' | 'Salida').
     */
    public static function tipoDesdeMovimiento(string $tipoMovimiento): string
    {
        return $tipoMovimiento === 'Ingreso Extra' ? self::TIPO_INGRESO : self::TIPO_SALIDA;
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'categoria_caja_id');
    }

    /**
     * Cuenta los movimientos registrados en caja asociados por ID o por nombre histórico (registros previos sin FK).
     */
    public function cantidadMovimientosAsociados(): int
    {
        $tipoMovimiento = $this->tipo === self::TIPO_INGRESO ? 'Ingreso Extra' : 'Egreso Caja';

        return Pago::where('categoria_caja_id', $this->id)
            ->orWhere(function (Builder $query) use ($tipoMovimiento): void {
                $query->whereNull('categoria_caja_id')
                    ->where('tipo_movimiento', $tipoMovimiento)
                    ->where('categoria', $this->nombre);
            })
            ->count();
    }
}
