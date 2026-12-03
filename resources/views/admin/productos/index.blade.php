@extends('layouts.admin')

@section('title', 'Productos')

@section('content')
<div class="page-heading">
    <div class="page-title mb-3">
        <div class="row g-3 align-items-center">
            <div class="col-12 col-md-5">
                <h3 class="mb-0">Productos</h3>
                <p class="text-subtitle text-muted mb-0">Inventario, códigos e imágenes del catálogo.</p>
            </div>
            <div class="col-12 col-md-7 d-flex flex-wrap justify-content-md-end align-items-center gap-2">
                @include('admin.partials.transferencias', ['modulo' => 'productos'])
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrear">
                    <i class="bi bi-plus-circle-fill"></i> Nuevo producto
                </button>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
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

    <section class="section">
        <div class="card">
            <div class="card-header pb-0">
                <h5 class="card-title mb-0">Listado de productos</h5>
            </div>

            <div class="card-body pt-2">
                <form method="GET" action="{{ route('admin.productos.index') }}" class="row g-3 mb-4">
                    <div class="col-12 col-md-5">
                        <label for="buscarProducto" class="form-label text-muted small fw-bold">Buscar por código, nombre, laboratorio o categoría</label>
                        <input id="buscarProducto" type="search" name="buscar" value="{{ $busqueda }}" class="form-control" placeholder="Escribe un código o nombre">
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="filtroCategoria" class="form-label text-muted small fw-bold">Categoría</label>
                        <select id="filtroCategoria" name="categoria_id" class="form-select">
                            <option value="">Todas las categorías</option>
                            @foreach($categorias as $cat)
                                <option value="{{ $cat->id }}" @selected((int) $categoriaId === $cat->id)>{{ $cat->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label for="filtroStock" class="form-label text-muted small fw-bold">Stock</label>
                        <select id="filtroStock" name="stock" class="form-select">
                            <option value="">Todo el stock</option>
                            <option value="bajo" @selected($stock === 'bajo')>Stock bajo (1-10)</option>
                            <option value="agotado" @selected($stock === 'agotado')>Agotado (0)</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-2 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1 fw-bold"><i class="bi bi-search"></i> Buscar</button>
                        <a href="{{ route('admin.productos.index') }}" class="btn btn-light-secondary" title="Limpiar filtros"><i class="bi bi-arrow-counterclockwise"></i></a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="table1">
                        <thead>
                            <tr class="text-muted small">
                                <th>#</th>
                                <th>Imagen</th>
                                <th>Producto</th>
                                <th>Código</th>
                                <th>Categoría</th>
                                <th>Laboratorio</th>
                                <th>Presentación</th>
                                <th>Precio</th>
                                <th>Stock</th>
                                <th>Receta</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($productos as $producto)
                                <tr>
                                    <td class="fw-bold">{{ ($productos->firstItem() ?? 1) + $loop->index }}</td>
                                    <td>
                                        @if($producto->imagen_url)
                                            <img src="{{ $producto->imagen_url }}" alt="{{ $producto->nombre_comercial }}" class="product-thumb" loading="lazy">
                                        @else
                                            <span class="product-thumb product-thumb-empty" aria-hidden="true"><i class="bi bi-capsule"></i></span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $producto->nombre_comercial ?: $producto->nombre }}</div>
                                        <small class="text-muted">Genérico: {{ $producto->nombre }}</small>
                                    </td>
                                    <td class="small">
                                        <span class="d-block text-secondary">{{ $producto->codigo_producto ?: '—' }}</span>
                                        <small class="text-muted">{{ $producto->codigo_barra ?: 'Sin código de barras' }}</small>
                                    </td>
                                    <td>{{ $producto->categoria?->nombre ?? 'General' }}</td>
                                    <td>{{ $producto->laboratorio?->nombre ?? '—' }}</td>
                                    <td>
                                        {{ $producto->presentacion ?: '—' }}
                                        @if($producto->concentacion)
                                            <small class="d-block text-muted">{{ $producto->concentacion }}</small>
                                        @endif
                                    </td>
                                    <td class="fw-bold">S/ {{ number_format((float) $producto->precio, 2) }}</td>
                                    <td>
                                        <span class="badge {{ $producto->stock > 10 ? 'bg-success' : ($producto->stock > 0 ? 'bg-warning' : 'bg-danger') }}">
                                            {{ $producto->stock }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge {{ $producto->usa_receta ? 'bg-primary' : 'bg-secondary' }}">
                                            {{ $producto->usa_receta ? 'Sí' : 'No' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-center gap-1">
                                            <button type="button" class="btn btn-outline-primary btn-sm px-2" data-bs-toggle="modal" data-bs-target="#modalEditar{{ $producto->id }}" title="Editar">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <form action="{{ route('admin.productos.destroy', $producto) }}" method="POST" onsubmit="return confirm('¿Eliminar este producto?')">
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
                                    <td colspan="11" class="text-center py-4 text-muted">No hay productos registrados con esos filtros.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                    <span class="text-muted small">
                        @if($productos->total() > 0)
                            Mostrando {{ $productos->firstItem() }} a {{ $productos->lastItem() }} de {{ $productos->total() }} productos.
                        @else
                            Sin resultados.
                        @endif
                    </span>
                    {{ $productos->links() }}
                </div>
            </div>
        </div>
    </section>
</div>

<!-- MODAL CREAR -->
<div class="modal fade" id="modalCrear" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form action="{{ route('admin.productos.store') }}" method="POST" enctype="multipart/form-data" data-producto-form>
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Agregar Nuevo Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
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
                            <label for="laboratorioProducto" class="form-label">Laboratorio <span class="text-danger">(*)</span></label>
                            <select id="laboratorioProducto" name="laboratorio_id" class="form-select" required>
                                <option value="">Selecciona un laboratorio</option>
                                @foreach($laboratorios as $laboratorio)
                                    <option value="{{ $laboratorio->id }}" @selected(old('laboratorio_id') == $laboratorio->id)>{{ $laboratorio->nombre }}</option>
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
                            <select id="sinonimiaProducto" name="sinonimia_id" class="form-select" data-role="sinonimia" required>
                                <option value="">Selecciona un nombre comercial</option>
                                @foreach($sinonimias as $sinonimia)
                                    <option
                                        value="{{ $sinonimia->id }}"
                                        data-generic-name="{{ $sinonimia->denominacion?->nombre }}"
                                        @selected(old('sinonimia_id') == $sinonimia->id)>
                                        {{ $sinonimia->nombre }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">Puedes agregar nombres comerciales desde su catálogo.</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="nombreGenerico" class="form-label">Nombre Genérico</label>
                            <input id="nombreGenerico" type="text" class="form-control" placeholder="Se completa según el nombre comercial" data-role="generico" readonly>
                            <small class="text-muted">Se completa automáticamente desde la Denominación Común Internacional (DCI).</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="formaFarmaceutica" class="form-label">Forma farmacéutica <span class="text-danger">(*)</span></label>
                            <select id="formaFarmaceutica" name="forma_farmaceutica_id" class="form-select" data-role="forma" required>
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
                                <span class="small text-muted" data-role="forma-descripcion">Elige una opción para consultar su descripción completa.</span>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="presentacionProducto" class="form-label">Presentación</label>
                            <select id="presentacionProducto" name="presentacion" class="form-select">
                                <option value="">Selecciona una presentación</option>
                                @foreach($presentaciones as $presentacion)
                                    <option value="{{ $presentacion->nombre }}" @selected(old('presentacion') === $presentacion->nombre)>{{ $presentacion->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="concentacionProducto" class="form-label">Concentración</label>
                            <input id="concentacionProducto" type="text" name="concentacion" class="form-control" value="{{ old('concentacion') }}" maxlength="100" placeholder="Ej. 500 mg">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="unidadProducto" class="form-label">Unidad de medida</label>
                            <input id="unidadProducto" type="text" name="unidad_medida" class="form-control" value="{{ old('unidad_medida') }}" maxlength="50" placeholder="Ej. caja, frasco, tableta">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="precioProducto" class="form-label">Precio (S/.) <span class="text-danger">(*)</span></label>
                            <input id="precioProducto" type="number" step="0.01" min="0" name="precio" class="form-control" value="{{ old('precio', '0.00') }}" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="stockProducto" class="form-label">Stock inicial <span class="text-danger">(*)</span></label>
                            <input id="stockProducto" type="number" min="0" name="stock" class="form-control" value="{{ old('stock', '0') }}" required>
                        </div>
                        <div class="col-md-8 mb-3">
                            <label for="accionProducto" class="form-label">Acción terapéutica</label>
                            <input id="accionProducto" type="text" name="accion_terapeutica" class="form-control" value="{{ old('accion_terapeutica') }}" maxlength="255" placeholder="Ej. Analgésico, antibiótico">
                        </div>
                        <div class="col-12 mb-3">
                            <label for="descripcionProducto" class="form-label">Descripción</label>
                            <textarea id="descripcionProducto" name="descripcion" rows="2" class="form-control" placeholder="Indicaciones, observaciones o composición">{{ old('descripcion') }}</textarea>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="imagenProducto" class="form-label">Imagen del producto</label>
                            <input id="imagenProducto" type="file" name="imagen" class="form-control" accept="image/png,image/jpeg,image/webp,image/gif" data-role="imagen-input">
                            <small class="text-muted">JPG, PNG, WebP o GIF. Máximo 4 MB.</small>
                        </div>
                        <div class="col-md-6 mb-3 d-flex align-items-center gap-3">
                            <div class="form-check form-switch mt-4">
                                <input class="form-check-input" type="checkbox" role="switch" id="usaRecetaProducto" name="usa_receta" value="1" @checked(old('usa_receta'))>
                                <label class="form-check-label" for="usaRecetaProducto">Requiere receta</label>
                            </div>
                            <img src="" alt="Vista previa" class="product-thumb-preview d-none" data-role="imagen-preview">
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

<!-- MODALES EDITAR -->
@foreach($productos as $producto)
    <div class="modal fade" id="modalEditar{{ $producto->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form action="{{ route('admin.productos.update', $producto) }}" method="POST" enctype="multipart/form-data" data-producto-form>
                @csrf
                @method('PUT')
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Editar {{ $producto->nombre_comercial ?: $producto->nombre }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Categoría <span class="text-danger">(*)</span></label>
                                <select name="categoria_id" class="form-select" required>
                                    @foreach($categorias as $cat)
                                        <option value="{{ $cat->id }}" @selected($producto->categoria_id == $cat->id)>{{ $cat->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Laboratorio <span class="text-danger">(*)</span></label>
                                <select name="laboratorio_id" class="form-select" required>
                                    @foreach($laboratorios as $laboratorio)
                                        <option value="{{ $laboratorio->id }}" @selected($producto->laboratorio_id == $laboratorio->id)>{{ $laboratorio->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Código del producto <span class="text-danger">(*)</span></label>
                                <input type="text" name="codigo_producto" class="form-control" value="{{ $producto->codigo_producto }}" maxlength="50" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Código de barras</label>
                                <input type="text" name="codigo_barra" class="form-control" value="{{ $producto->codigo_barra }}" maxlength="50">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre Comercial <span class="text-danger">(*)</span></label>
                                <select name="sinonimia_id" class="form-select" data-role="sinonimia" required>
                                    @foreach($sinonimias as $sinonimia)
                                        <option value="{{ $sinonimia->id }}" data-generic-name="{{ $sinonimia->denominacion?->nombre }}" @selected($producto->sinonimia_id == $sinonimia->id)>
                                            {{ $sinonimia->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre Genérico</label>
                                <input type="text" class="form-control" value="{{ $producto->nombre }}" data-role="generico" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Forma farmacéutica <span class="text-danger">(*)</span></label>
                                <select name="forma_farmaceutica_id" class="form-select" data-role="forma" required>
                                    @foreach($formasFarmaceuticas as $forma)
                                        <option value="{{ $forma->id }}" data-description="{{ $forma->descripcion }}" @selected($producto->forma_farmaceutica_id == $forma->id)>
                                            {{ $forma->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="small text-muted d-block mt-1" data-role="forma-descripcion"></span>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Presentación</label>
                                <select name="presentacion" class="form-select">
                                    <option value="">Sin presentación</option>
                                    @foreach($presentaciones as $presentacion)
                                        <option value="{{ $presentacion->nombre }}" @selected($producto->presentacion === $presentacion->nombre)>{{ $presentacion->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Concentración</label>
                                <input type="text" name="concentacion" class="form-control" value="{{ $producto->concentacion }}" maxlength="100">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Unidad de medida</label>
                                <input type="text" name="unidad_medida" class="form-control" value="{{ $producto->unidad_medida }}" maxlength="50">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Precio (S/.) <span class="text-danger">(*)</span></label>
                                <input type="number" step="0.01" min="0" name="precio" class="form-control" value="{{ $producto->precio }}" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Stock <span class="text-danger">(*)</span></label>
                                <input type="number" min="0" name="stock" class="form-control" value="{{ $producto->stock }}" required>
                            </div>
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Acción terapéutica</label>
                                <input type="text" name="accion_terapeutica" class="form-control" value="{{ $producto->accion_terapeutica }}" maxlength="255">
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Descripción</label>
                                <textarea name="descripcion" rows="2" class="form-control">{{ $producto->descripcion }}</textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Imagen del producto</label>
                                <input type="file" name="imagen" class="form-control" accept="image/png,image/jpeg,image/webp,image/gif" data-role="imagen-input">
                                <small class="text-muted">Déjalo vacío para conservar la imagen actual.</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="usaRecetaProducto{{ $producto->id }}" name="usa_receta" value="1" @checked($producto->usa_receta)>
                                    <label class="form-check-label" for="usaRecetaProducto{{ $producto->id }}">Requiere receta</label>
                                </div>
                                <img
                                    src="{{ $producto->imagen_url }}"
                                    alt="Vista previa"
                                    class="product-thumb-preview {{ $producto->imagen_url ? '' : 'd-none' }}"
                                    data-role="imagen-preview">
                            </div>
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

<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-producto-form]').forEach((form) => {
            const sinonimiaSelect = form.querySelector('[data-role="sinonimia"]');
            const nombreGenerico = form.querySelector('[data-role="generico"]');
            const formaSelect = form.querySelector('[data-role="forma"]');
            const descripcionForma = form.querySelector('[data-role="forma-descripcion"]');
            const imagenInput = form.querySelector('[data-role="imagen-input"]');
            const imagenPreview = form.querySelector('[data-role="imagen-preview"]');

            const actualizarNombreGenerico = () => {
                if (!sinonimiaSelect || !nombreGenerico) {
                    return;
                }

                const opcionSeleccionada = sinonimiaSelect.options[sinonimiaSelect.selectedIndex];
                nombreGenerico.value = opcionSeleccionada?.dataset.genericName ?? '';
            };

            const actualizarDescripcionForma = () => {
                if (!formaSelect || !descripcionForma) {
                    return;
                }

                const opcionSeleccionada = formaSelect.options[formaSelect.selectedIndex];
                descripcionForma.textContent = opcionSeleccionada?.dataset.description || 'Elige una opción para consultar su descripción completa.';
            };

            sinonimiaSelect?.addEventListener('change', actualizarNombreGenerico);
            formaSelect?.addEventListener('change', actualizarDescripcionForma);
            actualizarNombreGenerico();
            actualizarDescripcionForma();

            imagenInput?.addEventListener('change', () => {
                const [archivo] = imagenInput.files ?? [];

                if (!archivo || !imagenPreview) {
                    return;
                }

                imagenPreview.src = URL.createObjectURL(archivo);
                imagenPreview.classList.remove('d-none');
            });
        });

        @if($errors->any())
            const modalCrear = document.getElementById('modalCrear');

            if (modalCrear) {
                bootstrap.Modal.getOrCreateInstance(modalCrear).show();
            }
        @endif
    });
</script>
@endsection
