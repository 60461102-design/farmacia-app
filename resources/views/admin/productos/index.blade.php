@extends('layouts.admin')

@section('title', 'Productos')

@section('content')
<div class="page-heading">
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <div class="page-title mb-3">
        <div class="row">
            <div class="col-12 col-md-6 order-md-1 order-last">
                <h3>Productos</h3>
            </div>
            <div class="col-12 col-md-6 order-md-2 order-first d-flex justify-content-end align-items-center">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrear">
                    <i class="bi bi-plus-circle-fill"></i> Nuevo producto
                </button>
            </div>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-header pb-0">
                <h5 class="card-title">Listado de productos</h5>
            </div>
            
            <!-- Barra de Filtros de Búsqueda igual a la del Profesor -->
            <div class="card-body pt-2">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label text-muted small fw-bold">Buscar por código, nombre, laboratorio o categoría</label>
                        <input type="text" class="form-control" placeholder="Escribe un código o nombre">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-muted small fw-bold">Categoría</label>
                        <select class="form-select">
                            <option value="">Todas las categorías</option>
                            @foreach($categorias as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button class="btn btn-primary w-100 fw-bold">Buscar</button>
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible show fade">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Tabla Estructurada Idéntica a la del Profesor -->
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="table1">
                        <thead>
                            <tr class="text-muted small">
                                <th>#</th>
                                <th>Producto</th>
                                <th>Código</th>
                                <th>Categoría</th>
                                <th>Laboratorio</th>
                                <th>Presentación</th>
                                <th>Receta</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($productos as $key => $producto)
                                <tr>
                                    <td class="fw-bold">{{ $key + 1 }}</td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $producto->nombre_comercial ?: $producto->nombre }}</div>
                                        <small class="text-muted">Genérico: {{ $producto->nombre }}</small>
                                    </td>
                                    <td class="small">
                                        <span class="d-block text-secondary">{{ $producto->codigo_producto ?? 'CAT-01-P01' }}</span>
                                        <small class="text-muted">{{ $producto->codigo_barra ?? '790000000000' }}</small>
                                    </td>
                                    <td>{{ $producto->categoria->nombre ?? 'General' }}</td>
                                    <td>Genérico</td>
                                    <td>{{ $producto->presentacion ?? 'Caja x 20 tabletas' }}</td>
                                    <td>
                                        <span class="badge bg-danger">No</span>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-center gap-1">
                                            <button class="btn btn-outline-primary btn-sm px-2"><i class="bi bi-pencil-square"></i></button>
                                            <button class="btn btn-outline-danger btn-sm px-2"><i class="bi bi-trash-fill"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">No hay productos registrados aún.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- MODAL CREAR -->
<div class="modal fade" id="modalCrear" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form action="{{ route('admin.productos.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Agregar Nuevo Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="categoriaProducto" class="form-label">Categoría <span class="text-danger">(*)</span></label>
                            <select id="categoriaProducto" name="categoria_id" class="form-select" required>
                                <option value="">Selecciona una categoría</option>
                                @foreach($categorias as $cat)
                                    <option value="{{ $cat->id }}" @selected(old('categoria_id') == $cat->id)>{{ $cat->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="codigoProducto" class="form-label">Código del producto <span class="text-danger">(*)</span></label>
                            <input id="codigoProducto" type="text" name="codigo_producto" class="form-control" value="{{ old('codigo_producto') }}" maxlength="50" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="codigoBarra" class="form-label">Código de barras <span class="text-muted">(opcional)</span></label>
                            <input id="codigoBarra" type="text" name="codigo_barra" class="form-control" value="{{ old('codigo_barra') }}" maxlength="50">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="sinonimiaProducto" class="form-label">Nombre Comercial <span class="text-danger">(*)</span></label>
                            <select id="sinonimiaProducto" name="sinonimia_id" class="form-select" required>
                                <option value="">Selecciona un nombre comercial</option>
                                @foreach($sinonimias as $sinonimia)
                                    <option
                                        value="{{ $sinonimia->id }}"
                                        data-generic-name="{{ $sinonimia->denominacion->nombre }}"
                                        @selected(old('sinonimia_id') == $sinonimia->id)>
                                        {{ $sinonimia->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">Puedes agregar nombres comerciales desde su catálogo.</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="nombreGenerico" class="form-label">Nombre Genérico <span class="text-danger">(*)</span></label>
                            <input
                                id="nombreGenerico"
                                type="text"
                                class="form-control"
                                placeholder="Se completa según el nombre comercial seleccionado"
                                readonly
                                required>
                            <small class="text-muted">Se completa automáticamente desde la Denominación Común Internacional (DCI).</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="formaFarmaceutica" class="form-label">Forma farmacéutica <span class="text-danger">(*)</span></label>
                            <select id="formaFarmaceutica" name="forma_farmaceutica_id" class="form-select" required>
                                <option value="" data-description="">Selecciona una forma farmacéutica</option>
                                @foreach($formasFarmaceuticas as $forma)
                                    <option
                                        value="{{ $forma->id }}"
                                        data-description="{{ $forma->descripcion }}"
                                        @selected(old('forma_farmaceutica_id') == $forma->id)>
                                        {{ $forma->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="alert alert-light border-start border-primary border-3 py-2 mt-2 mb-0" role="status">
                                <strong class="d-block text-primary small">Descripción de la forma</strong>
                                <span id="descripcionForma" class="small text-muted">Elige una opción para consultar su descripción completa.</span>
                            </div>
                            <small class="text-muted">Puedes agregar opciones desde el catálogo de formas farmacéuticas.</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Precio (S/.)</label>
                            <input type="number" step="0.01" name="precio" class="form-control" value="{{ old('precio', '0.00') }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Stock Inicial</label>
                            <input type="number" name="stock" class="form-control" value="{{ old('stock', '0') }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Presentación</label>
                            <select name="presentacion" class="form-select">
                                <option value="">Selecciona una presentación</option>
                                @foreach($presentaciones as $presentacion)
                                    <option value="{{ $presentacion->nombre }}" @selected(old('presentacion') === $presentacion->nombre)>{{ $presentacion->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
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
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const sinonimiaSelect = document.getElementById('sinonimiaProducto');
        const nombreGenerico = document.getElementById('nombreGenerico');
        const formaSelect = document.getElementById('formaFarmaceutica');
        const descripcionForma = document.getElementById('descripcionForma');

        if (!sinonimiaSelect || !nombreGenerico || !formaSelect || !descripcionForma) {
            return;
        }

        const actualizarNombreGenerico = () => {
            const opcionSeleccionada = sinonimiaSelect.options[sinonimiaSelect.selectedIndex];
            nombreGenerico.value = opcionSeleccionada?.dataset.genericName ?? '';
        };

        sinonimiaSelect.addEventListener('change', actualizarNombreGenerico);
        actualizarNombreGenerico();

        const actualizarDescripcionForma = () => {
            const opcionSeleccionada = formaSelect.options[formaSelect.selectedIndex];
            descripcionForma.textContent = opcionSeleccionada?.dataset.description || 'Elige una opción para consultar su descripción completa.';
        };

        formaSelect.addEventListener('change', actualizarDescripcionForma);
        actualizarDescripcionForma();

        @if($errors->any())
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCrear')).show();
        @endif
    });
</script>
@endsection
