@extends('layouts.panel')

@section('title', 'Gestión de Usuarios - RECOLECTA')
@section('greeting', 'Gestión de Usuarios')
@section('role', 'Cuentas de acceso y permisos')

{{-- Entrada del módulo: una tarjeta por sección (componente compartido x-menu-modulo) --}}
@section('content')
    <x-menu-modulo :secciones="[
        ['ruta' => 'panel.usuarios-roles.personal.index', 'icono' => 'bi-person-badge', 'titulo' => 'Personal', 'descripcion' => 'Personal con cuenta de acceso', 'principal' => true],
        ['ruta' => 'panel.usuarios-roles.usuarios.index', 'icono' => 'bi-person-gear', 'titulo' => 'Ciudadanos', 'descripcion' => 'Cuentas de ciudadanos'],
        ['ruta' => 'panel.usuarios-roles.funciones.index', 'icono' => 'bi-wrench-adjustable', 'titulo' => 'Funciones y permisos', 'descripcion' => 'Qué puede hacer cada función en el panel'],
    ]" />
@endsection
