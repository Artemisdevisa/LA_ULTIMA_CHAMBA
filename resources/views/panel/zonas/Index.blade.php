@extends('layouts.panel')

@section('title', 'Zonas - RECOLECTA')
@section('greeting', 'Zonas')
@section('role', 'Ubicación geográfica del servicio')

{{-- Entrada del módulo: una tarjeta por sección (componente compartido x-menu-modulo) --}}
@section('content')
    <x-menu-modulo :secciones="[
        ['ruta' => 'panel.zonas.departamentos.index', 'icono' => 'bi-flag', 'titulo' => 'Departamentos', 'descripcion' => 'Departamentos del país', 'principal' => true],
        ['ruta' => 'panel.zonas.provincias.index', 'icono' => 'bi-map', 'titulo' => 'Provincias', 'descripcion' => 'Provincias por departamento'],
        ['ruta' => 'panel.zonas.distritos.index', 'icono' => 'bi-pin-map', 'titulo' => 'Distritos', 'descripcion' => 'Distritos por provincia'],
        ['ruta' => 'panel.zonas.zonas-servicio.index', 'icono' => 'bi-geo-alt', 'titulo' => 'Zonas de servicio', 'descripcion' => 'Perímetros de recolección por distrito'],
        ['ruta' => 'panel.zonas.mapa', 'icono' => 'bi-map-fill', 'titulo' => 'Mapa de zonas', 'descripcion' => 'Todas las zonas dibujadas en el mapa'],
    ]" />
@endsection
