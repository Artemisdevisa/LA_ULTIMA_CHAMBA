@extends('layouts.panel')

@section('title', 'Personal - RECOLECTA')
@section('greeting', 'Personal')
@section('role', 'Gestión del personal operativo')

{{-- Entrada del módulo: una tarjeta por sección (componente compartido x-menu-modulo) --}}
@section('content')
    <x-menu-modulo :secciones="[
        ['ruta' => 'panel.personal.listado.index', 'icono' => 'bi-person-badge', 'titulo' => 'Personal', 'descripcion' => 'Listado del personal', 'principal' => true],
        ['ruta' => 'panel.personal.funciones.index', 'icono' => 'bi-briefcase', 'titulo' => 'Funciones o Tipo Personal', 'descripcion' => 'Tipo de personal'],
        ['ruta' => 'panel.personal.contratos.index', 'icono' => 'bi-file-earmark-text', 'titulo' => 'Contratos', 'descripcion' => 'Contratos del personal'],
        ['ruta' => 'panel.personal.vacaciones.index', 'icono' => 'bi-sun', 'titulo' => 'Vacaciones', 'descripcion' => 'Días programados y pendientes'],
        ['ruta' => 'panel.personal.asistencias.index', 'icono' => 'bi-calendar-check', 'titulo' => 'Asistencias', 'descripcion' => 'Asistencia diaria'],
        ['ruta' => 'panel.grupos-personal.index', 'icono' => 'bi-people', 'titulo' => 'Grupos de Personal', 'descripcion' => 'Equipos para programar'],
    ]" />
@endsection
