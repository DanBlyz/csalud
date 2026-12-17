<?php

namespace App\Livewire\Administracion;

use App\Models\CategoriaCaja;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class CategoriasCajaIndex extends Component
{
    use WithPagination;

    public int $perPage = 10;

    public string $search = '';

    public string $filtroTipo = '';

    public string $filtroEstado = '';

    public bool $modalOpen = false;

    public ?int $categoriaCajaId = null;

    public string $nombre = '';

    public string $tipo = CategoriaCaja::TIPO_INGRESO;

    public string $descripcion = '';

    public bool $estado = true;

    public function mount(): void
    {
        if (! Auth::user()?->tieneAlgunPermiso(['gestion-catalogos', 'categorias-caja.ver', 'categorias-caja.gestionar'])) {
            abort(403, 'No cuenta con los permisos necesarios para acceder a Categorías Ingreso/Salida.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'nombre' => [
                'required',
                'string',
                'min:2',
                'max:100',
                Rule::unique('categorias_caja', 'nombre')
                    ->where(fn ($query) => $query->where('tipo', $this->tipo)->whereNull('deleted_at'))
                    ->ignore($this->categoriaCajaId),
            ],
            'tipo' => ['required', Rule::in([CategoriaCaja::TIPO_INGRESO, CategoriaCaja::TIPO_SALIDA])],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'estado' => ['boolean'],
        ];
    }

    /**
     * @var array<string, string>
     */
    protected array $messages = [
        'nombre.required' => 'El nombre de la categoría es obligatorio.',
        'nombre.min' => 'El nombre debe tener al menos 2 caracteres.',
        'nombre.max' => 'El nombre no debe exceder los 100 caracteres.',
        'nombre.unique' => 'Ya existe una categoría con este nombre para el tipo seleccionado.',
        'tipo.required' => 'Debe indicar si la categoría corresponde a un Ingreso o a una Salida.',
        'tipo.in' => 'El tipo seleccionado no es válido.',
        'descripcion.max' => 'La descripción no debe exceder los 500 caracteres.',
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroTipo(): void
    {
        $this->resetPage();
    }

    public function updatingFiltroEstado(): void
    {
        $this->resetPage();
    }

    public function abrirModalCrear(): void
    {
        if (! Auth::user()?->tienePermiso('categorias-caja.gestionar')) {
            $this->dispatch('swal', [
                'icon' => 'error',
                'title' => 'Acceso Denegado',
                'text' => 'No tiene permiso para administrar categorías de ingresos y salidas.',
            ]);

            return;
        }

        $this->resetValidation();
        $this->reset(['categoriaCajaId', 'nombre', 'descripcion']);
        $this->tipo = $this->filtroTipo !== '' ? $this->filtroTipo : CategoriaCaja::TIPO_INGRESO;
        $this->estado = true;
        $this->modalOpen = true;
    }

    public function abrirModalEditar(int $id): void
    {
        if (! Auth::user()?->tienePermiso('categorias-caja.gestionar')) {
            $this->dispatch('swal', [
                'icon' => 'error',
                'title' => 'Acceso Denegado',
                'text' => 'No tiene permiso para administrar categorías de ingresos y salidas.',
            ]);

            return;
        }

        $this->resetValidation();
        $categoria = CategoriaCaja::findOrFail($id);

        $this->categoriaCajaId = $categoria->id;
        $this->nombre = $categoria->nombre;
        $this->tipo = $categoria->tipo;
        $this->descripcion = $categoria->descripcion ?? '';
        $this->estado = (bool) $categoria->estado;
        $this->modalOpen = true;
    }

    public function cerrarModal(): void
    {
        $this->modalOpen = false;
        $this->resetValidation();
        $this->reset(['categoriaCajaId', 'nombre', 'descripcion']);
        $this->tipo = CategoriaCaja::TIPO_INGRESO;
        $this->estado = true;
    }

    public function guardar(): void
    {
        if (! Auth::user()?->tienePermiso('categorias-caja.gestionar')) {
            $this->dispatch('swal', [
                'icon' => 'error',
                'title' => 'Acceso Denegado',
                'text' => 'No tiene permiso para administrar categorías de ingresos y salidas.',
            ]);

            return;
        }

        $this->nombre = trim($this->nombre);
        $this->validate();

        $datos = [
            'nombre' => $this->nombre,
            'tipo' => $this->tipo,
            'descripcion' => trim($this->descripcion) ?: null,
            'estado' => $this->estado,
        ];

        if ($this->categoriaCajaId) {
            $categoria = CategoriaCaja::findOrFail($this->categoriaCajaId);
            $categoria->update($datos);

            $this->dispatch('swal', [
                'icon' => 'success',
                'title' => 'Categoría Actualizada',
                'text' => "La categoría '{$categoria->nombre}' ({$categoria->tipo}) fue actualizada correctamente.",
            ]);
        } else {
            $categoria = CategoriaCaja::create($datos);

            $this->dispatch('swal', [
                'icon' => 'success',
                'title' => 'Categoría Registrada',
                'text' => "La categoría '{$categoria->nombre}' ({$categoria->tipo}) fue creada exitosamente.",
            ]);
        }

        $this->cerrarModal();
    }

    public function toggleEstado(int $id): void
    {
        if (! Auth::user()?->tienePermiso('categorias-caja.gestionar')) {
            $this->dispatch('swal', [
                'icon' => 'error',
                'title' => 'Acceso Denegado',
                'text' => 'No tiene permiso para cambiar el estado de las categorías de caja.',
            ]);

            return;
        }

        $categoria = CategoriaCaja::findOrFail($id);
        $categoria->update([
            'estado' => ! $categoria->estado,
        ]);

        $estadoTexto = $categoria->estado ? 'activada' : 'desactivada';

        $this->dispatch('swal', [
            'icon' => 'success',
            'title' => 'Estado Actualizado',
            'text' => "La categoría '{$categoria->nombre}' fue {$estadoTexto}.",
        ]);
    }

    #[On('eliminarCategoriaCaja')]
    public function eliminar(int $id): void
    {
        if (! Auth::user()?->tienePermiso('categorias-caja.gestionar')) {
            $this->dispatch('swal', [
                'icon' => 'error',
                'title' => 'Acceso Denegado',
                'text' => 'No tiene permiso para eliminar categorías de ingresos y salidas.',
            ]);

            return;
        }

        $categoria = CategoriaCaja::findOrFail($id);
        $usos = $categoria->cantidadMovimientosAsociados();

        if ($usos > 0) {
            $this->dispatch('swal', [
                'icon' => 'error',
                'title' => 'No se puede eliminar',
                'text' => "Existen {$usos} movimiento(s) de caja registrados con esta categoría. Puede desactivarla para ocultarla en nuevos registros sin perder el historial.",
                'toast' => false,
            ]);

            return;
        }

        $nombre = $categoria->nombre;
        $categoria->delete();

        $this->dispatch('swal', [
            'icon' => 'success',
            'title' => 'Categoría Eliminada',
            'text' => "La categoría '{$nombre}' fue eliminada del sistema.",
        ]);
    }

    public function render(): View
    {
        $categoriasCaja = CategoriaCaja::query()
            ->when($this->filtroTipo !== '', fn ($q) => $q->where('tipo', $this->filtroTipo))
            ->when($this->filtroEstado !== '', fn ($q) => $q->where('estado', $this->filtroEstado === '1'))
            ->when($this->search !== '', function ($q): void {
                $q->where(function ($sub): void {
                    $sub->where('nombre', 'like', "%{$this->search}%")
                        ->orWhere('descripcion', 'like', "%{$this->search}%")
                        ->orWhere('tipo', 'like', "%{$this->search}%");
                });
            })
            ->orderBy('tipo', 'asc')
            ->orderBy('nombre', 'asc')
            ->paginate($this->perPage);

        return view('livewire.administracion.categorias-caja-index', [
            'categoriasCaja' => $categoriasCaja,
        ]);
    }
}
