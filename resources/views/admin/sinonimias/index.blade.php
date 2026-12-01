@extends('layouts.admin')

@section('title', 'Sinonimias')

@section('content')
<div class="page-heading">
    <div class="page-title mb-3">
        <h3>Sinonimias</h3>
        <p class="text-subtitle text-muted">Relaciona nombres alternativos con su denominación DCI.</p>
    </div>

    @include('admin.partials.transferencias', ['modulo' => 'sinonimias'])

    @if(session('success'))
        <div class="alert alert-success alert-dismissible show fade">
            {{ session('success') }}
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
            <div class="card-body">
                <h6>Buscar sinonimias</h6>
                <p class="text-muted small">Consulta por sinonimia o denominación DCI.</p>
                <form method="GET" action="{{ route('admin.sinonimias.index') }}" class="row g-2">
                    <div class="col-md-4">
                        <input class="form-control" name="buscar" value="{{ $busqueda }}" placeholder="Sinonimia o DCI">
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Buscar</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h6>Registrar sinonimia</h6>
                <p class="text-muted small">Asocia un nombre alternativo a una DCI registrada.</p>
                <form method="POST" action="{{ route('admin.sinonimias.store') }}" class="row g-2">
                    @csrf
                    <div class="col-md-4">
                        <select class="form-select" name="denominacion_id" required>
                            <option value="">Selecciona una DCI *</option>
                            @foreach($denominaciones as $denominacion)
                                <option value="{{ $denominacion->id }}" @selected(old('denominacion_id') == $denominacion->id)>
                                    {{ $denominacion->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input class="form-control" name="nombre" value="{{ old('nombre') }}" placeholder="Sinonimia *" required>
                    </div>
                    <div class="col-md-8">
                        <input class="form-control" name="descripcion" value="{{ old('descripcion') }}" placeholder="Descripción o notas (opcional)">
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-save"></i> Guardar sinonimia</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h6>Sinonimias registradas</h6>
                <p class="text-muted small">{{ $sinonimias->total() }} resultados</p>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr><th>Sinonimia</th><th>Denominación DCI</th><th>Descripción</th><th>Acciones</th></tr>
                        </thead>
                        <tbody>
                            @forelse($sinonimias as $sinonimia)
                                <tr>
                                    <td>{{ $sinonimia->nombre }}</td>
                                    <td>{{ $sinonimia->denominacion?->nombre ?? 'Sin denominación asociada' }}</td>
                                    <td class="text-muted small">{{ $sinonimia->descripcion ?: '—' }}</td>
                                    <td>
                                        <details class="mb-2">
                                            <summary class="text-primary" role="button">Editar</summary>
                                            <form method="POST" action="{{ route('admin.sinonimias.update', $sinonimia) }}" class="row g-2 mt-2">
                                                @csrf
                                                @method('PUT')
                                                <div class="col-12">
                                                    <select class="form-select" name="denominacion_id" required>
                                                        @foreach($denominaciones as $denominacion)
                                                            <option value="{{ $denominacion->id }}" @selected($sinonimia->denominacion_id === $denominacion->id)>
                                                                {{ $denominacion->nombre }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-12">
                                                    <input class="form-control" name="nombre" value="{{ $sinonimia->nombre }}" required>
                                                </div>
                                                <div class="col-12">
                                                    <input class="form-control" name="descripcion" value="{{ $sinonimia->descripcion }}" placeholder="Descripción o notas">
                                                </div>
                                                <div class="col-12">
                                                    <button class="btn btn-primary btn-sm" type="submit">Guardar</button>
                                                </div>
                                            </form>
                                        </details>
                                        <form method="POST" action="{{ route('admin.sinonimias.destroy', $sinonimia) }}" onsubmit="return confirm('¿Eliminar esta sinonimia?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm" type="submit">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No hay sinonimias registradas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $sinonimias->links() }}
            </div>
        </div>
    </section>
</div>
@endsection
