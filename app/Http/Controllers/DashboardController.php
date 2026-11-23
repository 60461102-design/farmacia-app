<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\Empleado;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $categoryStock = Categoria::query()
            ->withCount('productos')
            ->withSum('productos', 'stock')
            ->orderByDesc('productos_count')
            ->limit(6)
            ->get();

        return view('home', [
            'company' => Ajuste::query()->first(),
            'metrics' => [
                'products' => Producto::query()->count(),
                'stock' => (int) Producto::query()->sum('stock'),
                'low_stock' => Producto::query()->where('stock', '>', 0)->where('stock', '<=', 10)->count(),
                'out_of_stock' => Producto::query()->where('stock', '=', 0)->count(),
                'users' => User::query()->count(),
                'employees' => Empleado::query()->where('estado', 'activo')->count(),
                'branches' => Sucursal::query()->where('estado', true)->count(),
                'categories' => Categoria::query()->count(),
            ],
            'recentProducts' => Producto::query()
                ->with(['categoria', 'sinonimia.denominacion'])
                ->latest()
                ->limit(6)
                ->get(),
            'categoryStock' => $categoryStock,
        ]);
    }
}
