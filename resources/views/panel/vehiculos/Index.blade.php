@extends('layouts.panel')

@section('title', 'Vehículos - RECOLECTA')
@section('greeting', 'Vehículos')
@section('role', 'Gestión de la flota vehicular')

{{-- Entrada del módulo: una tarjeta por sección (componente compartido x-menu-modulo) --}}
@section('content')
    <x-menu-modulo :secciones="[
        ['ruta' => 'panel.vehiculos.listado', 'icono' => 'bi-truck', 'titulo' => 'Vehículos', 'descripcion' => 'Listado completo de la flota', 'principal' => true],
        ['ruta' => 'panel.vehiculos.marcas', 'icono' => 'bi-award', 'titulo' => 'Marcas', 'descripcion' => 'Marcas registradas'],
        ['ruta' => 'panel.vehiculos.modelos', 'icono' => 'bi-card-list', 'titulo' => 'Modelos', 'descripcion' => 'Modelos por marca'],
        ['ruta' => 'panel.vehiculos.colores', 'icono' => 'bi-palette', 'titulo' => 'Colores', 'descripcion' => 'Colores disponibles'],
        ['ruta' => 'panel.vehiculos.tipos_vehiculos', 'icono' => 'bi-tags', 'titulo' => 'Tipos de vehículo', 'descripcion' => 'Tipos de vehículo disponibles'],
        ['ruta' => 'panel.vehiculos.mantenimientos.index', 'icono' => 'bi-tools', 'titulo' => 'Mantenimiento', 'descripcion' => 'Programación de mantenimientos'],
    ]" />
@endsection
