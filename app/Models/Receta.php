<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Receta extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $table = 'recetas';

    protected $fillable = [
        'proforma_id',
        'cirugia_id',
        'tipo',
        'user_id',
        'activo',
        'observaciones',
        'usuario_creador_id',
        'usuario_modificador_id',
        'usuario_eliminador_id',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    /**
     * Determina si todos los ítems de la receta fueron despachados en su totalidad.
     */
    public function estaCompletamenteDespachada(): bool
    {
        $detalles = $this->detalles()->get(['id', 'despachado']);

        if ($detalles->isEmpty()) {
            return false;
        }

        return $detalles->every(fn (RecetaDetalle $det): bool => (bool) $det->despachado);
    }

    /**
     * Mantiene la receta activa mientras tenga ítems pendientes de despacho
     * y la marca como inactiva/completada una vez despachada al 100%.
     */
    public function sincronizarEstadoDespacho(): void
    {
        $nuevoEstadoActivo = ! $this->estaCompletamenteDespachada();

        if ((bool) $this->activo !== $nuevoEstadoActivo) {
            $this->update(['activo' => $nuevoEstadoActivo]);
        }
    }

    public function cirugia(): BelongsTo
    {
        return $this->belongsTo(Cirugia::class, 'cirugia_id');
    }

    public function proforma(): BelongsTo
    {
        return $this->belongsTo(Proforma::class, 'proforma_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(RecetaDetalle::class, 'receta_id');
    }
}
