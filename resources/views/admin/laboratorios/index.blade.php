@extends('layouts.admin')

@section('title', 'Laboratorios')

@section('content')
<div class="page-heading">
    <div class="page-title mb-3">
        <h3>Laboratorios</h3>
        <p class="text-subtitle text-muted">Administra los laboratorios y sus productos asociados.</p>
    </div>

    @include('admin.partials.transferencias', ['modulo' => 'laboratorios'])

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
                <h6>Buscar laboratorios</h6>
                <p class="text-muted small">Consulta por nombre, contacto, teléfono o correo.</p>
                <form method="GET" action="{{ route('admin.laboratorios.index') }}" class="row g-2">
                    <div class="col-md-5"><input class="form-control" name="buscar" value="{{ $busqueda }}" placeholder="Nombre o datos de contacto"></div>
                    <div class="col-auto"><button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Buscar</button></div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h6>Registrar laboratorio</h6>
                <p class="text-muted small">Agrega los datos del fabricante o laboratorio.</p>
                <form method="POST" action="{{ route('admin.laboratorios.store') }}" class="row g-3">
                    @csrf
                    <div class="col-md-4"><input class="form-control" name="nombre" value="{{ old('nombre') }}" placeholder="Nombre del laboratorio *" required></div>
                    <div class="col-md-4"><input class="form-control" name="persona_contacto" value="{{ old('persona_contacto') }}" placeholder="Persona de contacto"></div>
                    <div class="col-md-4"><input class="form-control" name="telefono" value="{{ old('telefono') }}" placeholder="Teléfono"></div>
                    <div class="col-md-4"><input class="form-control" type="email" name="email" value="{{ old('email') }}" placeholder="Correo electrónico"></div>
                    <div class="col-md-4"><input class="form-control" name="direccion" value="{{ old('direccion') }}" placeholder="Dirección"></div>
                    <div class="col-md-4">
                        <select class="form-select" name="estado" required>
                            <option value="activo">Activo</option>
                            <option value="inactivo" @selected(old('estado') === 'inactivo')>Inactivo</option>
                        </select>
                    </div>
                    <div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-save"></i> Guardar laboratorio</button></div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h6>Laboratorios registrados</h6>
                <p class="text-muted small">{{ $laboratorios->total() }} resultados</p>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead><tr><th>Nombre</th><th>Contacto</th><th>Teléfono</th><th>Correo</th><th>Productos</th><th>Estado</th><th>Acciones</th></tr></thead>
                        <tbody>
                            @forelse($laboratorios as $laboratorio)
                                <tr>
                                    <td>{{ $laboratorio->nombre }}</td>
                                    <td>{{ $laboratorio->persona_contacto ?: '—' }}</td>
                                    <td>{{ $laboratorio->telefono ?: '—' }}</td>
                                    <td>{{ $laboratorio->email ?: '—' }}</td>
                                    <td>{{ $laboratorio->productos_count }}</td>
                                    <td><span class="badge {{ $laboratorio->estado === 'activo' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($laboratorio->estado) }}</span></td>
                                    <td>
                                        <details class="mb-2">
                                            <summary class="text-primary" role="button">Editar</summary>
                                            <form method="POST" action="{{ route('admin.laboratorios.update', $laboratorio) }}" class="row g-2 mt-2">
                                                @csrf @method('PUT')
                                                <div class="col-12"><input class="form-control" name="nombre" value="{{ $laboratorio->nombre }}" required></div>
                                                <div class="col-12"><input class="form-control" name="persona_contacto" value="{{ $laboratorio->persona_contacto }}" placeholder="Contacto"></div>
                                                <div class="col-12"><input class="form-control" name="telefono" value="{{ $laboratorio->telefono }}" placeholder="Teléfono"></div>
                                                <div class="col-12"><input class="form-control" type="email" name="email" value="{{ $laboratorio->email }}" placeholder="Correo"></div>
                                                <div class="col-12"><input class="form-control" name="direccion" value="{{ $laboratorio->direccion }}" placeholder="Dirección"></div>
                                                <div class="col-12"><select class="form-select" name="estado"><option value="activo" @selected($laboratorio->estado === 'activo')>Activo</option><option value="inactivo" @selected($laboratorio->estado === 'inactivo')>Inactivo</option></select></div>
                                                <div class="col-12"><button class="btn btn-primary btn-sm">Guardar</button></div>
                                            </form>
                                        </details>
                                        <form method="POST" action="{{ route('admin.laboratorios.destroy', $laboratorio) }}" onsubmit="return confirm('¿Eliminar este laboratorio?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm" type="submit">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">No hay laboratorios registrados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $laboratorios->links() }}
            </div>
        </div>
    </section>
</div>
@endsection
