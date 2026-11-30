<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') - {{ config('app.name', 'Farmacia') }}</title>
    
    <link rel="shortcut icon" href="{{ asset('assets/images/logo-farmacia.jpg') }}" type="image/x-icon">
    <link rel="stylesheet" href="{{ asset('assets/compiled/css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/compiled/css/app-dark.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/compiled/css/iconly.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/compiled/css/auth.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/extensions/sweetalert2/sweetalert2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/farmacia-theme.css') }}">
</head>

<body>
    <script src="{{ asset('assets/static/js/initTheme.js') }}"></script>
    
    <div id="app">
        <div id="sidebar">
            <div class="sidebar-wrapper active">
                <div class="sidebar-header position-relative">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="logo">
                            <a href="{{ route('home') }}" aria-label="Ir al inicio">
                                <img src="{{ asset('assets/images/logo-farmacia.jpg') }}" alt="Logo Farmacia" class="sidebar-logo-img">
                            </a>
                        </div>
                        <div class="theme-toggle d-flex gap-2 align-items-center mt-2">
                            <i class="bi bi-sun-fill fs-5"></i>
                            <div class="form-check form-switch fs-6">
                                <input class="form-check-input me-0" type="checkbox" id="toggle-dark" style="cursor: pointer">
                                <label class="form-check-label"></label>
                            </div>
                            <i class="bi bi-moon-fill fs-5"></i>
                        </div>
                        <div class="sidebar-toggler x">
                            <a href="#" class="sidebar-hide d-xl-none d-block"><i class="bi bi-x bi-middle"></i></a>
                        </div>
                    </div>

                    <div class="sidebar-brand-copy">
                        <span class="sidebar-brand-name">Confianza Farmacéutica</span>
                        <p class="sidebar-tagline">Tú te sentirás vivaz con la confianza farmacéutica.</p>
                    </div>
                </div>
                
                <div class="sidebar-menu">
                    <ul class="menu">
                        <li @class(['sidebar-item', 'active' => request()->routeIs('home', 'admin.index')])>
                            <a href="{{ route('home') }}" class="sidebar-link">
                                <i class="bi bi-grid-fill"></i>
                                <span>Inicio</span>
                            </a>
                        </li>
                        <li @class(['sidebar-item', 'active' => request()->routeIs('admin.ajustes.*')])>
                            <a href="{{ route('admin.ajustes.index') }}" class="sidebar-link">
                                <i class="bi bi-gear-fill"></i>
                                <span>Ajustes</span>
                            </a>
                        </li>
                        <li @class(['sidebar-item', 'active' => request()->routeIs('admin.roles.*')])>
                            <a href="{{ route('admin.roles.index') }}" class="sidebar-link">
                                <i class="bi bi-shield-lock-fill"></i>
                                <span>Roles</span>
                            </a>
                        </li>
                        <li @class(['sidebar-item', 'active' => request()->routeIs('admin.users.*')])>
                            <a href="{{ route('admin.users.index') }}" class="sidebar-link">
                                <i class="bi bi-people-fill"></i>
                                <span>Usuarios</span>
                            </a>
                        </li>
                        <li @class(['sidebar-item', 'active' => request()->routeIs('admin.sucursales.*')])>
                            <a href="{{ route('admin.sucursales.index') }}" class="sidebar-link">
                                <i class="bi bi-house-door-fill"></i>
                                <span>Sucursales</span>
                            </a>
                        </li>
                        <li @class(['sidebar-item', 'active' => request()->routeIs('admin.categorias.*')])>
                            <a href="{{ route('admin.categorias.index') }}" class="sidebar-link">
                                <i class="bi bi-tags-fill"></i>
                                <span>Categorías</span>
                            </a>
                        </li>
                        <li @class(['sidebar-item', 'active' => request()->routeIs('admin.empleados.*')])>
                            <a href="{{ route('admin.empleados.index') }}" class="sidebar-link">
                                <i class="bi bi-person-badge-fill"></i>
                                <span>Empleados</span>
                            </a>
                        </li>
                        <li @class(['sidebar-item', 'active' => request()->routeIs('admin.laboratorios.*')])>
                            <a href="{{ route('admin.laboratorios.index') }}" class="sidebar-link">
                                <i class="bi bi-building"></i>
                                <span>Laboratorios</span>
                            </a>
                        </li>
                        <li @class(['sidebar-item', 'active' => request()->routeIs('admin.formas.*')])>
                            <a href="{{ route('admin.formas.index') }}" class="sidebar-link">
                                <i class="bi bi-capsule"></i>
                                <span>Formas farmacéuticas</span>
                            </a>
                        </li>
                        <li @class(['sidebar-item', 'active' => request()->routeIs('admin.presentaciones.*')])>
                            <a href="{{ route('admin.presentaciones.index') }}" class="sidebar-link">
                                <i class="bi bi-box-seam-fill"></i>
                                <span>Presentaciones</span>
                            </a>
                        </li>
                        <li @class(['sidebar-item', 'active' => request()->routeIs('admin.denominaciones.*')])>
                            <a href="{{ route('admin.denominaciones.index') }}" class="sidebar-link">
                                <i class="bi bi-bullseye"></i>
                                <span>Denominaciones (DCI)</span>
                            </a>
                        </li>
                        <li @class(['sidebar-item', 'active' => request()->routeIs('admin.sinonimias.*')])>
                            <a href="{{ route('admin.sinonimias.index') }}" class="sidebar-link">
                                <i class="bi bi-journal-text"></i>
                                <span>Sinonimias</span>
                            </a>
                        </li>
                        <li @class(['sidebar-item', 'active' => request()->is('admin/productos*')])>
                            <a href="{{ route('admin.productos.index') }}" class="sidebar-link">
                                <i class="bi bi-basket-fill"></i>
                                <span>Productos</span>
                            </a>
                        </li>
                        <li class="sidebar-item">
                            <a href="#" class="sidebar-link" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                <i class="bi bi-arrow-left-square-fill"></i>
                                <span>Cerrar sesión</span>
                            </a>
                            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                @csrf
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div id="main">
            <header class="mb-3">
                <a href="#" class="burger-btn d-block d-xl-none">
                    <i class="bi bi-justify fs-3"></i>
                </a>
            </header>
            <div class="page-heading">
                @yield('content')
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/compiled/js/app.js') }}"></script>
    @include('partials.flash-notifications')
    <script>
document.addEventListener('show.bs.modal', function (event) {
    document.body.appendChild(event.target);
});
</script>

</body>

</html>
