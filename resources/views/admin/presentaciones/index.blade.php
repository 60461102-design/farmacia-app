@extends('layouts.admin')

@section('title', 'Presentaciones')

@section('content')
<div class="page-heading">
    <div class="page-title mb-3">
        <h3>Presentaciones</h3>
        <p class="text-subtitle text-muted">Administra los empaques y formatos de los productos.</p>
    </div>

    @include('admin.partials.transferencias', ['modulo' => 'presentaciones'])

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
        <div class="card">
            <div class="card-body">
                <h6>Buscar presentaciones</h6>
                <p class="text-muted small">Consulta por empaque, formato o descripción.</p>
                <form method="GET" action="{{ route('admin.presentaciones.index') }}" class="row g-2">
                    <div class="col-md-4"><input class="form-control" name="buscar" value="{{ $busqueda }}" placeholder="Nombre o descripción"></div>
                    <div class="col-auto"><button class="btn btn-primary">Buscar</button></div>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <h6>Registrar presentación</h6>
                <p class="text-muted small">Ejemplo: caja x 100 tabletas, frasco x 120 ml o blíster x 10.</p>
                <form method="POST" action="{{ route('admin.presentaciones.store') }}" class="row g-3 mt-1">
                    @csrf
                    <div class="col-md-4"><input class="form-control" name="nombre" value="{{ old('nombre') }}" placeholder="Empaque o formato *" required></div>
                    <div class="col-md-4"><input class="form-control" name="descripcion" value="{{ old('descripcion') }}" placeholder="Descripción"></div>
                    <div class="col-md-4"><select class="form-select" name="estado"><option value="activo">Activa</option><option value="inactivo">Inactiva</option></select></div>
                    <div class="col-12"><button class="btn btn-primary">Guardar presentación</button></div>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <h6>Presentaciones registradas</h6>
                <p class="text-muted small">{{ $presentaciones->total() }} resultados</p>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead><tr><th>Empaque o formato</th><th>Descripción</th><th>Productos</th><th>Estado</th><th>Acciones</th></tr></thead>
                        <tbody>
                            @forelse($presentaciones as $presentacion)
                                <tr>
                                    <td>{{ $presentacion->nombre }}</td>
                                    <td>{{ $presentacion->descripcion ?: '—' }}</td>
                                    <td>{{ $productosPorPresentacion[$presentacion->nombre] ?? 0 }}</td>
                                    <td><span class="badge {{ $presentacion->estado === 'activo' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($presentacion->estado) }}</span></td>
                                    <td>
                                        <details class="mb-2">
                                            <summary class="text-primary" role="button">Editar</summary>
                                            <form method="POST" action="{{ route('admin.presentaciones.update', $presentacion) }}" class="row g-2 mt-2">
                                                @csrf @method('PUT')
                                                <div class="col-12"><input class="form-control" name="nombre" value="{{ $presentacion->nombre }}" required></div>
                                                <div class="col-12"><input class="form-control" name="descripcion" value="{{ $presentacion->descripcion }}" placeholder="Descripción"></div>
                                                <div class="col-12"><select class="form-select" name="estado"><option value="activo" @selected($presentacion->estado === 'activo')>Activa</option><option value="inactivo" @selected($presentacion->estado === 'inactivo')>Inactiva</option></select></div>
                                                <div class="col-12"><button class="btn btn-primary btn-sm">Guardar</button></div>
                                            </form>
                                        </details>
                                        <form method="POST" action="{{ route('admin.presentaciones.destroy', $presentacion) }}" onsubmit="return confirm('¿Eliminar esta presentación?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No hay presentaciones registradas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $presentaciones->links() }}
            </div>
        </div>
    </section>
</div>
@endsection
