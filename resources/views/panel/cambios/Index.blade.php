@extends('layouts.panel')

@section('title', 'Cambios - RECOLECTA')
@section('greeting', 'Cambios')
@section('role', 'Gestión de cambios operativos')

{{-- Entrada del módulo: una tarjeta por sección (componente compartido x-menu-modulo) --}}
@section('content')
    <x-menu-modulo :secciones="[
        ['ruta' => 'panel.cambios.historial.index', 'icono' => 'bi-arrow-left-right', 'titulo' => 'Gestión de Cambios', 'descripcion' => 'Historial y cambios masivos', 'principal' => true],
        ['ruta' => 'panel.cambios.motivos.index', 'icono' => 'bi-tags', 'titulo' => 'Catálogo de Motivos', 'descripcion' => 'Motivos de cambio'],
    ]" />
@endsection
