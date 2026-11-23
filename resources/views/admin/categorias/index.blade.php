@extends('layouts.admin')

@section('title', 'Categorías')

@section('content')
<div class="page-heading">
    <div class="page-title mb-3">
        <div class="row">
            <div class="col-12 col-md-6 order-md-1 order-last">
                <h3>Categorías</h3>
            </div>
            <div class="col-12 col-md-6 order-md-2 order-first d-flex justify-content-end align-items-center">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrear">
                    <i class="bi bi-plus-circle-fill"></i> Nueva Categoría
                </button>
            </div>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body pt-3">
                
                <!-- Barra de Búsqueda Superior Idéntica a la del Profesor -->
                <div class="row g-2 mb-4">
                    <div class="col-md-10">
                        <input type="text" class="form-control" placeholder="Escribe el nombre de la categoría">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary w-100 fw-bold">Buscar</button>
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible show fade">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible show fade">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Tabla Estructurada con el Conteo de Productos -->
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-muted small">
                                <th style="width: 5%">#</th>
                                <th style="width: 55%">Nombre</th>
                                <th style="width: 25%">Productos</th>
                                <th style="width: 15%" class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($categorias as $key => $categoria)
                                <tr>
                                    <td class="fw-bold text-secondary">{{ $key + 1 }}</td>
                                    <td class="fw-bold text-dark">{{ $categoria->nombre }}</td>
                                    <!-- Muestra la cantidad real usando la relación del modelo -->
                                    <td class="text-secondary fw-bold">{{ $categoria->productos_count ?? $categoria->productos()->count() }}</td>
                                    <td>
                                        <div class="d-flex justify-content-center gap-1">
                                            <!-- Botón Editar -->
                                            <button class="btn btn-outline-primary btn-sm px-2" data-bs-toggle="modal" data-bs-target="#modalEditar{{ $categoria->id }}">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            
                                            <!-- Botón Eliminar -->
                                            <form action="{{ route('admin.categorias.destroy', $categoria->id) }}" method="POST" onsubmit="return confirm('¿Estás seguro de eliminar esta categoría?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm px-2">
                                                    <i class="bi bi-trash-fill"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                <!-- MODAL EDITAR CATEGORÍA -->
                                <div class="modal fade" id="modalEditar{{ $categoria->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <form action="{{ route('admin.categorias.update', $categoria->id) }}" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Editar Categoría</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Nombre de la Categoría</label>
                                                        <input type="text" name="nombre" class="form-control" value="{{ $categoria->nombre }}" required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                    <button type="submit" class="btn btn-success">Guardar Cambios</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">No hay categorías registradas aún.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 text-muted small">
                    Mostrando 1 a {{ $categorias->count() }} de {{ $categorias->count() }} categorías (10 por página).
                </div>
            </div>
        </div>
    </section>
</div>

<!-- MODAL CREAR CATEGORÍA -->
<div class="modal fade" id="modalCrear" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('admin.categorias.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Agregar Nueva Categoría</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nombre de la Categoría</label>
                        <input type="text" name="nombre" class="form-control" placeholder="Ej. Analgésicos, Antibióticos" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
