@extends('layouts.admin')

@section('title', 'Denominaciones (DCI)')

@section('content')
<div class="page-heading">
    <div class="page-title mb-3">
        <h3>Denominaciones (DCI)</h3>
        <p class="text-subtitle text-muted">Administra las denominaciones comunes internacionales.</p>
    </div>

    @include('admin.partials.transferencias', ['modulo' => 'denominaciones'])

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
                <h6>Buscar denominaciones</h6>
                <p class="text-muted small">Consulta por DCI o sinonimia.</p>
                <form method="GET" action="{{ route('admin.denominaciones.index') }}" class="row g-2">
                    <div class="col-md-4"><input class="form-control" name="buscar" value="{{ $busqueda }}" placeholder="Denominación o sinonimia"></div>
                    <div class="col-auto"><button class="btn btn-primary">Buscar</button></div>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <h6>Registrar denominación DCI</h6>
                <p class="text-muted small">Registra el principio activo por su denominación común internacional.</p>
                <form method="POST" action="{{ route('admin.denominaciones.store') }}" class="row g-3 mt-1">
                    @csrf
                    <div class="col-md-4"><input class="form-control" name="nombre" value="{{ old('nombre') }}" placeholder="Denominación DCI *" required></div>
                    <div class="col-md-4"><textarea class="form-control" name="descripcion" rows="1" placeholder="Descripción">{{ old('descripcion') }}</textarea></div>
                    <div class="col-md-4"><select class="form-select" name="estado"><option value="activo">Activa</option><option value="inactivo">Inactiva</option></select></div>
                    <div class="col-12"><button class="btn btn-primary">Guardar DCI</button></div>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <h6>Denominaciones registradas</h6>
                <p class="text-muted small">{{ $denominaciones->total() }} resultados</p>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead><tr><th>DCI</th><th>Descripción</th><th>Sinonimias</th><th>Productos</th><th>Estado</th><th>Acciones</th></tr></thead>
                        <tbody>
                            @forelse($denominaciones as $denominacion)
                                <tr>
                                    <td>{{ $denominacion->nombre }}</td>
                                    <td>{{ $denominacion->descripcion ?: '—' }}</td>
                                    <td>{{ $denominacion->sinonimias_count }}</td>
                                    <td>{{ $productosPorDenominacion[$denominacion->id] ?? 0 }}</td>
                                    <td><span class="badge {{ $denominacion->estado === 'activo' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($denominacion->estado) }}</span></td>
                                    <td>
                                        <details class="mb-2">
                                            <summary class="text-primary" role="button">Editar</summary>
                                            <form method="POST" action="{{ route('admin.denominaciones.update', $denominacion) }}" class="row g-2 mt-2">
                                                @csrf @method('PUT')
                                                <div class="col-12"><input class="form-control" name="nombre" value="{{ $denominacion->nombre }}" required></div>
                                                <div class="col-12"><textarea class="form-control" name="descripcion" rows="2" placeholder="Descripción">{{ $denominacion->descripcion }}</textarea></div>
                                                <div class="col-12"><select class="form-select" name="estado"><option value="activo" @selected($denominacion->estado === 'activo')>Activa</option><option value="inactivo" @selected($denominacion->estado === 'inactivo')>Inactiva</option></select></div>
                                                <div class="col-12"><button class="btn btn-primary btn-sm">Guardar</button></div>
                                            </form>
                                        </details>
                                        <form method="POST" action="{{ route('admin.denominaciones.destroy', $denominacion) }}" onsubmit="return confirm('¿Eliminar esta denominación?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">No hay denominaciones DCI registradas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $denominaciones->links() }}
            </div>
        </div>
    </section>
</div>
@endsection
