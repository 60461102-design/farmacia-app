@extends('layouts.admin')

@section('title', 'Empleados')

@section('content')
    <div class="page-heading">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h3 class="mb-0">Empleados</h3>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @include('admin.partials.transferencias', ['modulo' => 'empleados'])
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createEmpleadoModal">
                    <i class="bi bi-person-plus-fill me-1" aria-hidden="true"></i>Nuevo empleado
                </button>
            </div>
        </div>
    </div>

    <div class="page-content">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header pb-0">
                        <h4 class="card-title">Listado de empleados registrados</h4>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="{{ route('admin.empleados.index') }}" class="mb-3">
                            <label for="empleado-search" class="form-label">Buscar por empleado, documento, usuario o sucursal</label>
                            <div class="input-group">
                                <input
                                    id="empleado-search"
                                    type="search"
                                    name="search"
                                    class="form-control"
                                    value="{{ $search }}"
                                    placeholder="Escribe nombre, documento o sucursal"
                                    maxlength="255">
                                <button type="submit" class="btn btn-primary" aria-label="Buscar empleados">
                                    <i class="bi bi-search" aria-hidden="true"></i>
                                    <span class="d-none d-sm-inline">Buscar</span>
                                </button>
                                @if ($search !== '')
                                    <a href="{{ route('admin.empleados.index') }}" class="btn btn-light-secondary">Limpiar</a>
                                @endif
                            </div>
                        </form>

                        @if ($search !== '')
                            <div class="alert alert-info py-2 mb-3" role="status" aria-live="polite">
                                <i class="bi bi-info-circle-fill me-2" aria-hidden="true"></i>
                                Se encontraron
                                <strong>{{ $empleados->total() }}</strong>
                                {{ $empleados->total() === 1 ? 'resultado' : 'resultados' }}
                                para <strong>“{{ $search }}”</strong>.
                            </div>
                        @endif

                        <div class="table-responsive">
                            <table class="table table-striped align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col" style="width: 6%;">#</th>
                                        <th scope="col">Empleado</th>
                                        <th scope="col">Documento</th>
                                        <th scope="col">Usuario</th>
                                        <th scope="col">Sucursal</th>
                                        <th scope="col">Teléfono</th>
                                        <th scope="col" class="text-center">Estado</th>
                                        <th scope="col" class="text-center" style="width: 12%;">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($empleados as $empleado)
                                        <tr>
                                            <td>{{ $empleados->firstItem() + $loop->iteration - 1 }}</td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    @if ($empleado->avatar)
                                                        <img
                                                            src="{{ asset('storage/'.$empleado->avatar) }}"
                                                            alt=""
                                                            class="rounded-circle flex-shrink-0"
                                                            width="36"
                                                            height="36"
                                                            style="object-fit: cover;">
                                                    @else
                                                        <i class="bi bi-person-circle fs-4 text-muted" aria-hidden="true"></i>
                                                    @endif
                                                    <span class="text-break">{{ $empleado->nombres }} {{ $empleado->apellidos }}</span>
                                                </div>
                                            </td>
                                            <td class="text-break">{{ $empleado->tipo_doc }}: {{ $empleado->numero_doc }}</td>
                                            <td class="text-break">
                                                {{ $empleado->usuario->name }}<br>
                                                <small class="text-muted">{{ $empleado->usuario->email }}</small>
                                            </td>
                                            <td class="text-break">{{ $empleado->sucursal->nombre }}</td>
                                            <td class="text-break">{{ $empleado->telefono }}</td>
                                            <td class="text-center">
                                                @if ($empleado->estado === 'activo')
                                                    <span class="badge bg-success">Activo</span>
                                                @else
                                                    <span class="badge bg-secondary">Inactivo</span>
                                                @endif
                                            </td>
                                            <td class="text-center text-nowrap">
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-success me-1"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editEmpleadoModal-{{ $empleado->id }}"
                                                    aria-label="Editar empleado {{ $empleado->nombres }} {{ $empleado->apellidos }}">
                                                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                </button>
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-danger"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#deleteEmpleadoModal-{{ $empleado->id }}"
                                                    aria-label="Eliminar empleado {{ $empleado->nombres }} {{ $empleado->apellidos }}">
                                                    <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-muted py-4">
                                                No hay empleados registrados.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-3">
                            <p class="text-muted mb-0">
                                Mostrando {{ $empleados->firstItem() ?? 0 }} a {{ $empleados->lastItem() ?? 0 }} de {{ $empleados->total() }} empleados
                            </p>
                            {{ $empleados->onEachSide(1)->links('admin.empleados.pagination') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="createEmpleadoModal" tabindex="-1" aria-labelledby="createEmpleadoModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable empleado-modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.empleados.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="search" value="{{ $search }}">
                    <input type="hidden" name="_empleado_form" value="create">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="createEmpleadoModalLabel">Crear empleado</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body empleado-modal-body">
                        @if ($errors->any() && old('_empleado_form') === 'create')
                            <div class="alert alert-danger" role="alert">Revisa los datos del formulario.</div>
                        @endif
                        @include('admin.empleados._form-fields', [
                            'empleado' => null,
                            'isEditing' => false,
                            'formPrefix' => 'create-empleado',
                            'formActive' => old('_empleado_form') === 'create',
                        ])
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Crear empleado</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @foreach ($empleados as $empleado)
        @php
            $isEditingThisEmpleado = old('_empleado_form') === 'edit' && (string) old('_empleado_id') === (string) $empleado->id;
        @endphp

        <div
            class="modal fade"
            id="editEmpleadoModal-{{ $empleado->id }}"
            tabindex="-1"
            aria-labelledby="editEmpleadoModalLabel-{{ $empleado->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable empleado-modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.empleados.update', $empleado) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="_empleado_form" value="edit">
                        <input type="hidden" name="_empleado_id" value="{{ $empleado->id }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editEmpleadoModalLabel-{{ $empleado->id }}">Editar empleado</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body empleado-modal-body">
                            @if ($isEditingThisEmpleado && $errors->any())
                                <div class="alert alert-danger" role="alert">Revisa los datos del formulario.</div>
                            @endif
                            @include('admin.empleados._form-fields', [
                                'empleado' => $empleado,
                                'isEditing' => true,
                                'formPrefix' => 'edit-empleado-'.$empleado->id,
                                'formActive' => $isEditingThisEmpleado,
                            ])
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Guardar cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div
            class="modal fade"
            id="deleteEmpleadoModal-{{ $empleado->id }}"
            tabindex="-1"
            aria-labelledby="deleteEmpleadoModalLabel-{{ $empleado->id }}"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.empleados.destroy', $empleado) }}">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="search" value="{{ $search }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deleteEmpleadoModalLabel-{{ $empleado->id }}">Eliminar empleado</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            ¿Seguro que deseas eliminar a
                            <strong>{{ $empleado->nombres }} {{ $empleado->apellidos }}</strong>?
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-danger">Eliminar empleado</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

    @if ($errors->any() && old('_empleado_form') === 'create')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('createEmpleadoModal')).show();
            });
        </script>
    @elseif ($errors->any() && old('_empleado_form') === 'edit')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const empleadoId = {{ Illuminate\Support\Js::from(old('_empleado_id')) }};
                const modal = document.getElementById(`editEmpleadoModal-${empleadoId}`);

                if (modal) {
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                }
            });
        </script>
    @endif

    <script>
        document.querySelectorAll('[data-avatar-input]').forEach((input) => {
            const preview = document.getElementById(input.dataset.avatarPreview);
            const placeholder = document.getElementById(input.dataset.avatarPlaceholder);
            const initialSrc = input.dataset.avatarInitialSrc;
            let previewUrl = null;

            input.addEventListener('change', (event) => {
                const [file] = event.target.files;

                if (previewUrl) {
                    URL.revokeObjectURL(previewUrl);
                    previewUrl = null;
                }

                if (file) {
                    previewUrl = URL.createObjectURL(file);
                    preview.src = previewUrl;
                    preview.classList.remove('d-none');
                    placeholder.classList.add('d-none');

                    return;
                }

                if (initialSrc) {
                    preview.src = initialSrc;
                    preview.classList.remove('d-none');
                    placeholder.classList.add('d-none');

                    return;
                }

                preview.removeAttribute('src');
                preview.classList.add('d-none');
                placeholder.classList.remove('d-none');
            });
        });
    </script>
    <style>
        .empleado-modal-dialog {
            max-height: calc(100vh - 2rem);
        }

        .empleado-modal-dialog .modal-content {
            max-height: calc(100vh - 2rem);
        }

        .empleado-modal-body {
            overflow-y: auto;
        }

        @media (max-height: 760px) {
            .empleado-modal-dialog {
                margin-top: 0.5rem;
                margin-bottom: 0.5rem;
            }

            .empleado-modal-dialog .modal-content {
                max-height: calc(100vh - 1rem);
            }
        }
    </style>
@endsection
