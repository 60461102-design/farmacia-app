@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
@php
    $companyName = $company?->nombre ?: 'Mazer Farmacia';
    $maximumCategoryCount = max(1, (int) ($categoryStock->max('productos_count') ?? 0));
@endphp

<style>
    .dashboard-shell {
        --ink: #0b0b0f;
        --muted: #6b7280;
        --line: #e9d5ff;
        --violet: #6d28d9;
        --violet-light: #8b5cf6;
        --violet-dark: #4c1d95;
        --violet-soft: #f7f4ff;
        position: relative;
    }
    .dashboard-shell::before {
        content: "";
        position: absolute;
        width: 340px;
        height: 340px;
        top: -170px;
        right: -90px;
        border: 1px solid rgba(139, 92, 246, 0.18);
        border-radius: 50%;
        box-shadow: 0 0 0 45px rgba(139, 92, 246, 0.035), 0 0 0 90px rgba(109, 40, 217, 0.025);
        pointer-events: none;
        z-index: 0;
    }
    .dashboard-heading { position:relative; z-index:1; display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; margin-bottom:1.25rem; }
    .dashboard-heading h3 { margin:0; color:var(--ink); font-weight:800; letter-spacing:-.02em; }
    .dashboard-heading p { margin:.25rem 0 0; color:var(--muted); }
    .dashboard-date { color:var(--muted); font-size:.875rem; white-space:nowrap; }
    .metric-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:1rem; position:relative; z-index:1; }
    .metric-card {
        position:relative; overflow:hidden; min-height:136px;
        border:1px solid var(--line); border-radius:16px;
        background:linear-gradient(145deg,#ffffff 0%,#fcfbff 100%);
        padding:1.1rem;
        box-shadow:0 2px 4px rgba(76,29,149,.04),0 10px 22px rgba(76,29,149,.06),0 20px 44px rgba(76,29,149,.06),inset 0 1px 0 #fff;
        transform:perspective(900px) translateZ(0);
        transition:transform .35s cubic-bezier(.2,.8,.2,1),box-shadow .35s ease;
    }
    .metric-card::after {
        content:""; position:absolute; width:120px; height:120px;
        right:-42px; bottom:-62px; border-radius:50%;
        background:radial-gradient(circle,rgba(139,92,246,.16),transparent 70%);
        pointer-events:none;
    }
    .metric-card:hover {
        transform:perspective(900px) rotateX(3deg) rotateY(-3deg) translateY(-6px) translateZ(14px);
        box-shadow:0 4px 8px rgba(76,29,149,.05),0 16px 30px rgba(76,29,149,.09),0 34px 70px rgba(76,29,149,.14),inset 0 1px 0 #fff;
    }
    .metric-card .metric-top { display:flex; align-items:center; justify-content:space-between; }
    .metric-card .metric-icon { width:44px; height:44px; display:grid; place-items:center; border-radius:12px; font-size:1.15rem; box-shadow:inset 0 1px 0 rgba(255,255,255,.5),0 6px 14px rgba(76,29,149,.12); transform:perspective(500px) rotateY(-6deg); }
    .metric-card h2 { margin:.8rem 0 .15rem; color:var(--ink); font-size:1.75rem; font-weight:800; }
    .metric-card p { margin:0; color:var(--muted); font-size:.875rem; }
    .icon-products { background:linear-gradient(135deg,#ede9fe,#ddd6fe); color:var(--violet); }
    .icon-stock { background:linear-gradient(135deg,#0b0b0f,#2d2d38); color:#ffffff; }
    .icon-low { background:linear-gradient(135deg,#f7f4ff,#ede9fe); color:var(--violet-dark); }
    .icon-out { background:linear-gradient(135deg,#4c1d95,#2e1065); color:#ffffff; }
    .dashboard-grid { display:grid; grid-template-columns:minmax(0,1.55fr) minmax(280px,.75fr); gap:1rem; margin-top:1rem; position:relative; z-index:1; }
    .dashboard-panel {
        border:1px solid var(--line); border-radius:16px;
        background:linear-gradient(145deg,#ffffff 0%,#fcfbff 100%);
        box-shadow:0 2px 4px rgba(76,29,149,.04),0 10px 24px rgba(76,29,149,.06),inset 0 1px 0 #fff;
        transform:perspective(1000px) translateZ(0);
        transition:transform .35s cubic-bezier(.2,.8,.2,1),box-shadow .35s ease;
    }
    .dashboard-panel:hover { transform:perspective(1000px) rotateX(1.5deg) rotateY(-1.5deg) translateY(-3px) translateZ(10px); box-shadow:0 14px 34px rgba(76,29,149,.12); }
    .panel-header { min-height:64px; display:flex; align-items:center; justify-content:space-between; gap:.75rem; padding:1rem 1.1rem; border-bottom:1px solid var(--line); }
    .panel-header h5 { margin:0; color:var(--ink); font-weight:750; }
    .category-row { display:grid; grid-template-columns:minmax(100px,.7fr) 2fr 48px; align-items:center; gap:.75rem; padding:.72rem 1.1rem; border-bottom:1px solid #f1ecff; }
    .category-row:last-child { border-bottom:0; }
    .category-name { color:var(--ink); font-size:.875rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .category-track { height:8px; overflow:hidden; border-radius:999px; background:#f1ecff; box-shadow:inset 0 1px 2px rgba(76,29,149,.08); }
    .category-fill { height:100%; border-radius:999px; background:linear-gradient(90deg,#8b5cf6,#6d28d9,#4c1d95); box-shadow:0 2px 8px rgba(109,40,217,.35); }
    .category-value { color:var(--muted); font-size:.8rem; text-align:right; }
    .quick-grid { display:grid; grid-template-columns:1fr 1fr; gap:.65rem; padding:1rem; }
    .quick-link { min-height:82px; display:flex; flex-direction:column; justify-content:center; gap:.45rem; border:1px solid var(--line); border-radius:12px; color:var(--ink); text-decoration:none; padding:.75rem; background:#fff; box-shadow:0 4px 12px rgba(76,29,149,.05); transition:.25s ease; transform:perspective(600px) translateZ(0); }
    .quick-link i { color:var(--violet); font-size:1.15rem; }
    .quick-link span { font-size:.82rem; font-weight:700; }
    .quick-link:hover { border-color:var(--violet); background:var(--violet-soft); color:var(--violet-dark); transform:perspective(600px) rotateY(-4deg) translateY(-3px) translateZ(8px); box-shadow:0 12px 24px rgba(109,40,217,.16); }
    .inventory-table { width:100%; border-collapse:collapse; }
    .inventory-table th { color:var(--muted); font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; padding:.75rem 1.1rem; border-bottom:1px solid var(--line); }
    .inventory-table td { padding:.82rem 1.1rem; border-bottom:1px solid #f1ecff; color:var(--ink); font-size:.875rem; }
    .inventory-table tr:last-child td { border-bottom:0; }
    .stock-badge { display:inline-block; min-width:48px; border-radius:8px; padding:.25rem .45rem; text-align:center; font-size:.75rem; font-weight:700; }
    .stock-ok { background:linear-gradient(135deg,#ede9fe,#ddd6fe); color:var(--violet-dark); }
    .stock-low { background:linear-gradient(135deg,#f7f4ff,#ede9fe); color:var(--violet); }
    .stock-empty { background:linear-gradient(135deg,#0b0b0f,#2d2d38); color:#ffffff; }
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
            <div class="metric-top"><div class="metric-icon icon-products"><i class="bi bi-box-seam"></i></div></div>
            <h2>{{ number_format($metrics['products']) }}</h2>
            <p>Productos registrados</p>
        </article>
        <article class="metric-card">
            <div class="metric-top"><div class="metric-icon icon-stock"><i class="bi bi-stack"></i></div></div>
            <h2>{{ number_format($metrics['stock']) }}</h2>
            <p>Unidades en inventario</p>
        </article>
        <article class="metric-card">
            <div class="metric-top"><div class="metric-icon icon-low"><i class="bi bi-exclamation-triangle"></i></div></div>
            <h2>{{ number_format($metrics['low_stock']) }}</h2>
            <p>Productos con stock bajo</p>
        </article>
        <article class="metric-card">
            <div class="metric-top"><div class="metric-icon icon-out"><i class="bi bi-x-circle"></i></div></div>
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
