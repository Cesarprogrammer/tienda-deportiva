<?php

use Illuminate\Support\Facades\Route;

// SPA: Vue Router maneja todas las rutas que no son /api (tienda y /admin)
Route::view('/{any?}', 'app')->where('any', '^(?!api|build/|storage/).*$');
