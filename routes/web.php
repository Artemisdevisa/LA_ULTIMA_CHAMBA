<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'InicioRsu')->name('inicio');

Route::view('/login', 'Login')->name('login');

Route::prefix('panel')->name('panel.')->group(function () {
    Route::view('/', 'PanelAdministracion')->name('dashboard');

    Route::prefix('vehiculos')->name('vehiculos.')->group(function () {
        Route::view('/', 'panel.vehiculos.Index')->name('index');
        Route::view('/listado', 'panel.vehiculos.Listado')->name('listado');
        Route::view('/marcas', 'panel.vehiculos.Marcas')->name('marcas');
        Route::view('/modelos', 'panel.vehiculos.Modelos')->name('modelos');
        Route::view('/colores', 'panel.vehiculos.Colores')->name('colores');
        Route::view('/tipos', 'panel.vehiculos.Tipos')->name('tipos');
    });

    Route::view('/personal', 'panel.EnConstruccion', [
        'modulo' => 'Personal',
        'descripcion' => 'Gestión del personal operativo',
    ])->name('personal');

    Route::view('/zonas', 'panel.EnConstruccion', [
        'modulo' => 'Zonas',
        'descripcion' => 'Zonas de cobertura del distrito',
    ])->name('zonas');

    Route::view('/programacion', 'panel.EnConstruccion', [
        'modulo' => 'Programación',
        'descripcion' => 'Programación de la recolección',
    ])->name('programacion');

    Route::view('/turnos', 'panel.EnConstruccion', [
        'modulo' => 'Turnos',
        'descripcion' => 'Turnos de trabajo del personal',
    ])->name('turnos');

    Route::view('/recorridos', 'panel.EnConstruccion', [
        'modulo' => 'Recorridos',
        'descripcion' => 'Recorridos de las unidades',
    ])->name('recorridos');

    Route::view('/usuarios-roles', 'panel.EnConstruccion', [
        'modulo' => 'Usuarios y Roles',
        'descripcion' => 'Cuentas de acceso y permisos',
    ])->name('usuarios-roles');

    Route::view('/resenas', 'panel.EnConstruccion', [
        'modulo' => 'Reseñas',
        'descripcion' => 'Calificaciones de los vecinos',
    ])->name('resenas');

    Route::view('/reportes', 'panel.EnConstruccion', [
        'modulo' => 'Reportes',
        'descripcion' => 'Reportes e indicadores del servicio',
    ])->name('reportes');
});
