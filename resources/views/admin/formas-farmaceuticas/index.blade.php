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
        <div class="d-flex justify-content-between align-items-center mb-3 gap-2 flex-wrap">
            <div><h5>Formas farmacéuticas</h5><p class="text-muted small mb-0">Consulta y administra las formas disponibles para tus productos.</p></div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @include('admin.partials.transferencias', ['modulo' => 'formas-farmaceuticas'])
                <a href="#registrar-forma" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Nueva forma</a>
            </div>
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
                                        <form method="POST" action="{{ route('admin.formas.destroy', $forma) }}" onsubmit="return confirm('¿Eliminar esta forma farmacéutica? Las formas con productos asociados no se pueden eliminar.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm" @disabled($forma->productos_count > 0) title="{{ $forma->productos_count > 0 ? 'No se puede eliminar: tiene productos asociados' : 'Eliminar forma farmacéutica' }}">
                                                <i class="bi bi-trash-fill" aria-hidden="true"></i> Eliminar
                                            </button>
                                        </form>
                                    </td>
                                </tr>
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
