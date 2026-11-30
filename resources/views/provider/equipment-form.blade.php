@extends('layouts.dashboard')

@section('title', $equipment->exists ? 'Edit Machinery Equipment' : 'Add Machinery Equipment')

@section('content')
    @php
        $isAdminPage = (bool) ($isAdmin ?? false);
        $formAction = $equipment->exists
            ? ($isAdminPage ? route('admin.equipment.update', $equipment) : route('provider.equipment.update', $equipment))
            : ($isAdminPage ? route('admin.equipment.store') : route('provider.equipment.store'));
        $cancelRoute = $isAdminPage ? route('admin.equipment.index') : route('provider.equipment.index');
        $selectedCategory = old('category', $equipment->category);
    @endphp

    @include('provider.partials.equipment-form-content', [
        'formEquipment' => $equipment,
        'formAction' => $formAction,
        'cancelRoute' => $cancelRoute,
        'isAdminPage' => $isAdminPage,
        'isModal' => false,
        'categories' => $categories,
        'locations' => $locations,
        'selectedCategory' => $selectedCategory,
    ])
@endsection
