@extends('layouts.admin')

@section('title', 'Categorías')

@section('content')
<div class="page-heading">
    <div class="page-title mb-3">
        <div class="row g-3 align-items-center">
            <div class="col-12 col-md-5">
                <h3 class="mb-0">Categorías</h3>
                <p class="text-subtitle text-muted mb-0">Agrupa los productos del inventario por tipo.</p>
            </div>
            <div class="col-12 col-md-7 d-flex flex-wrap justify-content-md-end align-items-center gap-2">
                @include('admin.partials.transferencias', ['modulo' => 'categorias'])
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrear">
                    <i class="bi bi-plus-circle-fill"></i> Nueva Categoría
                </button>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible show fade">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible show fade">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="section">
        <div class="card">
            <div class="card-body pt-3">
                <form method="GET" action="{{ route('admin.categorias.index') }}" class="row g-2 mb-4">
                    <div class="col-md-10">
                        <input type="search" name="buscar" value="{{ $busqueda }}" class="form-control" placeholder="Escribe el nombre o la descripción de la categoría">
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1 fw-bold"><i class="bi bi-search"></i> Buscar</button>
                        <a href="{{ route('admin.categorias.index') }}" class="btn btn-light-secondary" title="Limpiar"><i class="bi bi-arrow-counterclockwise"></i></a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr class="text-muted small">
                                <th style="width: 5%">#</th>
                                <th style="width: 35%">Nombre</th>
                                <th style="width: 30%">Descripción</th>
                                <th style="width: 15%">Productos</th>
                                <th style="width: 15%" class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($categorias as $key => $categoria)
                                <tr>
                                    <td class="fw-bold text-secondary">{{ $key + 1 }}</td>
                                    <td class="fw-bold text-dark">{{ $categoria->nombre }}</td>
                                    <td class="text-muted small">{{ $categoria->descripcion ?: '—' }}</td>
                                    <td class="text-secondary fw-bold">{{ $categoria->productos_count }}</td>
                                    <td>
                                        <div class="d-flex justify-content-center gap-1">
                                            <button type="button" class="btn btn-outline-primary btn-sm px-2" data-bs-toggle="modal" data-bs-target="#modalEditar{{ $categoria->id }}" title="Editar">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <form action="{{ route('admin.categorias.destroy', $categoria->id) }}" method="POST" onsubmit="return confirm('¿Estás seguro de eliminar esta categoría?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm px-2" title="Eliminar">
                                                    <i class="bi bi-trash-fill"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">No hay categorías registradas con esos filtros.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 text-muted small">
                    Mostrando {{ $categorias->count() }} categorías.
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
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="nombreCategoria" class="form-label fw-bold">Nombre de la Categoría</label>
                        <input id="nombreCategoria" type="text" name="nombre" class="form-control" value="{{ old('nombre') }}" placeholder="Ej. Analgésicos, Antibióticos" required>
                    </div>
                    <div class="mb-0">
                        <label for="descripcionCategoria" class="form-label fw-bold">Descripción</label>
                        <textarea id="descripcionCategoria" name="descripcion" rows="3" class="form-control" placeholder="Describe qué productos pertenecen a esta categoría">{{ old('descripcion') }}</textarea>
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

<!-- MODALES EDITAR CATEGORÍA -->
@foreach($categorias as $categoria)
    <div class="modal fade" id="modalEditar{{ $categoria->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('admin.categorias.update', $categoria->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Editar Categoría</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nombre de la Categoría</label>
                            <input type="text" name="nombre" class="form-control" value="{{ $categoria->nombre }}" required>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-bold">Descripción</label>
                            <textarea name="descripcion" rows="3" class="form-control">{{ $categoria->descripcion }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection
