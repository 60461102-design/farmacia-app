@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
@php
    $companyName = $company?->nombre ?: 'Mazer Farmacia';
    $maximumCategoryCount = max(1, (int) ($categoryStock->max('productos_count') ?? 0));
@endphp

<style>
    .dashboard-shell { --ink:#0b0b0f; --muted:#6b7280; --line:#e9d5ff; --violet:#6d28d9; --violet-dark:#4c1d95; --violet-soft:#f7f4ff; }
    .dashboard-heading { display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; margin-bottom:1.25rem; }
    .dashboard-heading h3 { margin:0; color:var(--ink); font-weight:800; }
    .dashboard-heading p { margin:.25rem 0 0; color:var(--muted); }
    .dashboard-date { color:var(--muted); font-size:.875rem; white-space:nowrap; }
    .metric-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:1rem; }
    .metric-card { min-height:130px; border:1px solid var(--line); border-radius:8px; background:#fff; padding:1.1rem; box-shadow:0 6px 18px rgba(31,45,61,.04); }
    .metric-card .metric-top { display:flex; align-items:center; justify-content:space-between; }
    .metric-card .metric-icon { width:42px; height:42px; display:grid; place-items:center; border-radius:8px; font-size:1.1rem; }
    .metric-card h2 { margin:.8rem 0 .15rem; color:var(--ink); font-size:1.75rem; font-weight:800; }
    .metric-card p { margin:0; color:var(--muted); font-size:.875rem; }
    .icon-blue { background:#ede9fe; color:#6d28d9; }
    .icon-green { background:#0b0b0f; color:#ffffff; }
    .icon-orange { background:#f7f4ff; color:#4c1d95; }
    .icon-red { background:#0b0b0f; color:#c4b5fd; }
    .dashboard-grid { display:grid; grid-template-columns:minmax(0,1.55fr) minmax(280px,.75fr); gap:1rem; margin-top:1rem; }
    .dashboard-panel { border:1px solid var(--line); border-radius:8px; background:#fff; box-shadow:0 6px 18px rgba(31,45,61,.04); }
    .panel-header { min-height:64px; display:flex; align-items:center; justify-content:space-between; gap:.75rem; padding:1rem 1.1rem; border-bottom:1px solid var(--line); }
    .panel-header h5 { margin:0; color:var(--ink); font-weight:750; }
    .category-row { display:grid; grid-template-columns:minmax(100px,.7fr) 2fr 48px; align-items:center; gap:.75rem; padding:.72rem 1.1rem; border-bottom:1px solid #f1f3f7; }
    .category-row:last-child { border-bottom:0; }
    .category-name { color:var(--ink); font-size:.875rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .category-track { height:8px; overflow:hidden; border-radius:4px; background:#eff2f7; }
    .category-fill { height:100%; border-radius:4px; background:linear-gradient(90deg, #6d28d9, #4c1d95); }
    .category-value { color:var(--muted); font-size:.8rem; text-align:right; }
    .quick-grid { display:grid; grid-template-columns:1fr 1fr; gap:.65rem; padding:1rem; }
    .quick-link { min-height:82px; display:flex; flex-direction:column; justify-content:center; gap:.45rem; border:1px solid var(--line); border-radius:8px; color:var(--ink); text-decoration:none; padding:.75rem; transition:.15s ease; }
    .quick-link i { color:var(--violet); font-size:1.15rem; }
    .quick-link span { font-size:.82rem; font-weight:700; }
    .quick-link:hover { border-color:var(--violet); background:var(--violet-soft); color:var(--violet-dark); transform:translateY(-1px); }
    .inventory-table { width:100%; border-collapse:collapse; }
    .inventory-table th { color:var(--muted); font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; padding:.75rem 1.1rem; border-bottom:1px solid var(--line); }
    .inventory-table td { padding:.82rem 1.1rem; border-bottom:1px solid #f1f3f7; color:var(--ink); font-size:.875rem; }
    .inventory-table tr:last-child td { border-bottom:0; }
    .stock-badge { display:inline-block; min-width:48px; border-radius:6px; padding:.25rem .45rem; text-align:center; font-size:.75rem; font-weight:700; }
    .stock-ok { background:#ede9fe; color:#4c1d95; }
    .stock-low { background:#f7f4ff; color:#6d28d9; }
    .stock-empty { background:#0b0b0f; color:#ffffff; }
    @media (max-width:1199px) { .metric-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width:767px) { .dashboard-heading { align-items:flex-start; flex-direction:column; } .dashboard-grid { grid-template-columns:1fr; } .metric-grid { grid-template-columns:1fr 1fr; } }
    @media (max-width:480px) { .metric-grid { grid-template-columns:1fr; } .category-row { grid-template-columns:1fr 1.4fr 38px; } .inventory-table th:nth-child(3), .inventory-table td:nth-child(3) { display:none; } }
</style>

<div class="dashboard-shell">
    <div class="dashboard-heading">
        <div>
            <h3></h3>
            <p>Resumen operativo de {{ $companyName }}</p>
        </div>
        <div class="dashboard-date">
            <i class="bi bi-calendar3 me-1"></i>{{ now()->translatedFormat('l, d \d\e F') }}
        </div>
    </div>

    <div class="metric-grid">
        <article class="metric-card">
            <div class="metric-top"><div class="metric-icon icon-blue"><i class="bi bi-box-seam"></i></div></div>
            <h2>{{ number_format($metrics['products']) }}</h2>
            <p>Productos registrados</p>
        </article>
        <article class="metric-card">
            <div class="metric-top"><div class="metric-icon icon-green"><i class="bi bi-stack"></i></div></div>
            <h2>{{ number_format($metrics['stock']) }}</h2>
            <p>Unidades en inventario</p>
        </article>
        <article class="metric-card">
            <div class="metric-top"><div class="metric-icon icon-orange"><i class="bi bi-exclamation-triangle"></i></div></div>
            <h2>{{ number_format($metrics['low_stock']) }}</h2>
            <p>Productos con stock bajo</p>
        </article>
        <article class="metric-card">
            <div class="metric-top"><div class="metric-icon icon-red"><i class="bi bi-x-circle"></i></div></div>
            <h2>{{ number_format($metrics['out_of_stock']) }}</h2>
            <p>Productos agotados</p>
        </article>
    </div>

    <div class="dashboard-grid">
        <section class="dashboard-panel">
            <div class="panel-header">
                <h5>Inventario por categoría</h5>
                <a href="{{ route('admin.categorias.index') }}" class="btn btn-sm btn-light-secondary">Ver categorías</a>
            </div>
            @forelse ($categoryStock as $category)
                @php
                    $width = (int) $category->productos_count === 0 ? 0 : round(((int) $category->productos_count / $maximumCategoryCount) * 100);
                @endphp
                <div class="category-row">
                    <div class="category-name" title="{{ $category->nombre }}">{{ $category->nombre }}</div>
                    <div class="category-track"><div class="category-fill" style="width: {{ $width }}%"></div></div>
                    <div class="category-value">{{ number_format((int) $category->productos_count) }}</div>
                </div>
            @empty
                <div class="text-muted text-center py-4">No hay categorías registradas.</div>
            @endforelse
        </section>

        <aside class="dashboard-panel">
            <div class="panel-header"><h5>Accesos directos</h5></div>
            <div class="quick-grid">
                <a class="quick-link" href="{{ route('admin.productos.index') }}"><i class="bi bi-basket"></i><span>Productos</span></a>
                <a class="quick-link" href="{{ route('admin.users.index') }}"><i class="bi bi-person-plus"></i><span>Usuarios</span></a>
                <a class="quick-link" href="{{ route('admin.empleados.index') }}"><i class="bi bi-person-badge"></i><span>Personal</span></a>
                <a class="quick-link" href="{{ route('admin.sucursales.index') }}"><i class="bi bi-shop"></i><span>Sucursales</span></a>
            </div>
        </aside>

        <section class="dashboard-panel">
            <div class="panel-header">
                <h5>Últimos productos</h5>
                <a href="{{ route('admin.productos.index') }}" class="btn btn-sm btn-light-secondary">Inventario</a>
            </div>
            <div class="table-responsive">
                <table class="inventory-table">
                    <thead><tr><th>Producto</th><th>Categoría</th><th>Precio</th><th class="text-end">Stock</th></tr></thead>
                    <tbody>
                        @forelse ($recentProducts as $product)
                            @php
                                $stockClass = $product->stock == 0 ? 'stock-empty' : ($product->stock <= 10 ? 'stock-low' : 'stock-ok');
                            @endphp
                            <tr>
                                <td><strong>{{ $product->nombre_comercial ?: $product->nombre }}</strong></td>
                                <td>{{ $product->categoria?->nombre ?: 'Sin categoría' }}</td>
                                <td>{{ $company?->divisa ?: 'PEN' }} {{ number_format((float) $product->precio, 2) }}</td>
                                <td class="text-end"><span class="stock-badge {{ $stockClass }}">{{ $product->stock }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">No hay productos registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="dashboard-panel">
            <div class="panel-header"><h5>Estado general</h5></div>
            <div class="p-3">
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Sucursales activas</span><strong>{{ $metrics['branches'] }}</strong></div>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Personal activo</span><strong>{{ $metrics['employees'] }}</strong></div>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Usuarios</span><strong>{{ $metrics['users'] }}</strong></div>
                <div class="d-flex justify-content-between py-2"><span class="text-muted">Categorías</span><strong>{{ $metrics['categories'] }}</strong></div>
            </div>
        </aside>
    </div>
</div>
@endsection
