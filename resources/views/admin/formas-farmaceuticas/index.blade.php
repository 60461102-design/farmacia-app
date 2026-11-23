@extends('layouts.admin')

@section('title', 'Formas farmacéuticas')

@section('content')
<div class="page-heading">
    <div class="page-title mb-3">
        <h3>Formas farmacéuticas</h3>
        <p class="text-subtitle text-muted">Catálogo oficial de formas farmacéuticas.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible show fade">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button></div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible show fade">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button></div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <section class="section">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div><h5>Formas farmacéuticas</h5><p class="text-muted small mb-0">Consulta y administra las formas disponibles para tus productos.</p></div>
            <a href="#registrar-forma" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Nueva forma</a>
        </div>
        <div class="card">
            <div class="card-body">
                <h6>Buscar formas farmacéuticas</h6>
                <p class="text-muted small">Busca por código o nombre.</p>
                <form method="GET" action="{{ route('admin.formas.index') }}" class="row g-2">
                    <div class="col-md-5"><input class="form-control" name="buscar" value="{{ $busqueda }}" placeholder="Ej.: TAB, tableta..."></div>
                    <div class="col-auto"><button class="btn btn-primary" type="submit">Buscar</button></div>
                </form>
            </div>
        </div>
        <div class="card" id="registrar-forma">
            <div class="card-body">
                <h6>Registrar forma farmacéutica</h6>
                <form method="POST" action="{{ route('admin.formas.store') }}" class="row g-3 mt-1">
                    @csrf
                    <div class="col-md-3"><input class="form-control" name="codigo" value="{{ old('codigo') }}" placeholder="Código (opcional)"></div>
                    <div class="col-md-4"><input class="form-control" name="nombre" value="{{ old('nombre') }}" placeholder="Nombre *" required></div>
                    <div class="col-md-3"><input class="form-control" name="descripcion" value="{{ old('descripcion') }}" placeholder="Descripción"></div>
                    <div class="col-md-2"><select class="form-select" name="estado"><option value="activo">Activa</option><option value="inactivo">Inactiva</option></select></div>
                    <div class="col-12"><button class="btn btn-primary">Guardar forma</button></div>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <h6>Catálogo de formas farmacéuticas</h6>
                <p class="text-muted small">{{ $formas->total() }} resultados</p>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead><tr><th>N.º</th><th>Código</th><th>Nombre</th><th>Descripción</th><th>Productos</th><th>Estado</th><th>Acciones</th></tr></thead>
                        <tbody>
                            @forelse($formas as $forma)
                                <tr>
                                    <td>{{ $formas->firstItem() + $loop->index }}</td>
                                    <td>{{ $forma->codigo ?: '—' }}</td>
                                    <td>{{ $forma->nombre }}</td>
                                    <td>{{ $forma->descripcion ?: '—' }}</td>
                                    <td>{{ $forma->productos_count }}</td>
                                    <td><span class="badge {{ $forma->estado === 'activo' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($forma->estado) }}</span></td>
                                    <td>
                                        <details class="mb-2">
                                            <summary class="text-primary" role="button">Editar</summary>
                                            <form method="POST" action="{{ route('admin.formas.update', $forma) }}" class="row g-2 mt-2">
                                                @csrf @method('PUT')
                                                <div class="col-12"><input class="form-control" name="codigo" value="{{ $forma->codigo }}" placeholder="Código"></div>
                                                <div class="col-12"><input class="form-control" name="nombre" value="{{ $forma->nombre }}" required></div>
                                                <div class="col-12"><input class="form-control" name="descripcion" value="{{ $forma->descripcion }}" placeholder="Descripción"></div>
                                                <div class="col-12"><select class="form-select" name="estado"><option value="activo" @selected($forma->estado === 'activo')>Activa</option><option value="inactivo" @selected($forma->estado === 'inactivo')>Inactiva</option></select></div>
                                                <div class="col-12"><button class="btn btn-primary btn-sm">Guardar</button></div>
                                            </form>
                                        </details>
                                        <button
                                            class="btn btn-outline-danger btn-sm"
                                            type="button"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteFormaModal-{{ $forma->id }}">
                                            <i class="bi bi-trash-fill" aria-hidden="true"></i> Eliminar
                                        </button>
                                    </td>
                                </tr>
                                <div
                                    class="modal fade"
                                    id="deleteFormaModal-{{ $forma->id }}"
                                    tabindex="-1"
                                    aria-labelledby="deleteFormaModalLabel-{{ $forma->id }}"
                                    aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('admin.formas.destroy', $forma) }}">
                                                @csrf
                                                @method('DELETE')
                                                <div class="modal-header bg-danger text-white">
                                                    <h5 class="modal-title" id="deleteFormaModalLabel-{{ $forma->id }}">
                                                        <i class="bi bi-trash-fill me-2" aria-hidden="true"></i>Eliminar forma farmacéutica
                                                    </h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="mb-2">
                                                        ¿Seguro que deseas eliminar <strong>{{ $forma->nombre }}</strong>{{ $forma->codigo ? ' ('.$forma->codigo.')' : '' }}?
                                                    </p>
                                                    <p class="text-danger mb-0">
                                                        <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>
                                                        Las formas con productos asociados no se pueden eliminar.
                                                    </p>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">
                                                        <i class="bi bi-x-circle me-1" aria-hidden="true"></i>Cancelar
                                                    </button>
                                                    <button type="submit" class="btn btn-danger" @disabled($forma->productos_count > 0)>
                                                        <i class="bi bi-trash-fill me-1" aria-hidden="true"></i>Eliminar forma
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">No hay formas farmacéuticas registradas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $formas->links() }}
            </div>
        </div>
    </section>
</div>
@endsection
