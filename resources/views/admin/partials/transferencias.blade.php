@php
    $transferSlug = str_replace('-', '', $modulo);
    $transferErrors = session('import_errors', []);
@endphp

<div class="d-flex flex-wrap align-items-center gap-2 admin-transfer" data-transfer="{{ $modulo }}">
    <a href="{{ route('admin.transferencias.export', $modulo) }}" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-download" aria-hidden="true"></i> Exportar CSV
    </a>
    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#importModal-{{ $transferSlug }}">
        <i class="bi bi-upload" aria-hidden="true"></i> Importar CSV
    </button>
</div>

@if(! empty($transferErrors))
    <div class="alert alert-warning alert-dismissible show fade mt-3 mb-0">
        <strong class="d-block mb-1">Algunas filas no se importaron:</strong>
        <ul class="mb-0 small">
            @foreach($transferErrors as $transferError)
                <li>{{ $transferError }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
@endif

<div class="modal fade" id="importModal-{{ $transferSlug }}" tabindex="-1" aria-labelledby="importModalLabel-{{ $transferSlug }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.transferencias.import', $modulo) }}" enctype="multipart/form-data">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importModalLabel-{{ $transferSlug }}">
                        <i class="bi bi-upload me-1" aria-hidden="true"></i> Importar {{ $modulo }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-3">
                        Sube un archivo CSV separado por punto y coma (;). Descarga primero la plantilla con
                        <strong>Exportar CSV</strong> para usar exactamente las mismas columnas.
                    </p>
                    <label for="archivo-{{ $transferSlug }}" class="form-label fw-bold">Archivo CSV</label>
                    <input id="archivo-{{ $transferSlug }}" type="file" name="archivo" class="form-control" accept=".csv,.txt,text/csv" required>
                    <div class="form-text">Tamaño máximo: 5 MB. Las filas existentes se actualizan.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-file-earmark-arrow-up me-1" aria-hidden="true"></i> Importar
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
