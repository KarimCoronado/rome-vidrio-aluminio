<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PublicController extends Controller
{
    public function inicio(): View
    {
        return view('inicio', [
            'categorias' => config('catalogo.categorias'),
        ]);
    }

    public function tienda(): View
    {
        return view('tienda.index', [
            'categorias' => config('catalogo.categorias'),
        ]);
    }
}
