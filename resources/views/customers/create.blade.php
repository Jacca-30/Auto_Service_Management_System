@extends('layouts.app')

@section('title', 'Naujas klientas')

@section('content')

    <div class="mb-8">
        <a href="{{ route('customers.index') }}"
           class="text-sm font-medium text-blue-600 hover:text-blue-800">
            ← Grįžti į klientų sąrašą
        </a>

        <h1 class="mt-4 text-3xl font-bold text-slate-800">
            Naujo kliento registravimas
        </h1>

        <p class="mt-2 text-sm text-slate-500">
            Autoservisas: {{ auth()->user()->tenant->name }}
        </p>
    </div>

    <div class="max-w-2xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">

        <form method="POST" action="{{ route('customers.store') }}" class="space-y-6">
            @csrf

            {{-- Kliento informacija --}}
            <div class="border-b border-slate-200 pb-5">
                <h2 class="text-xl font-bold text-slate-800">
                    Kliento informacija
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Užpildykite kliento kontaktinius duomenis.
                </p>
            </div>

            <div>
                <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">
                    Vardas ir pavardė
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-800 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                    placeholder="Pvz., Jonas Jonaitis"
                >

                @error('name')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">
                    El. paštas
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-800 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                    placeholder="Pvz., jonas@email.com"
                >

                @error('email')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="mb-2 block text-sm font-semibold text-slate-700">
                    Telefono numeris
                </label>

                <input
                    type="text"
                    id="phone"
                    name="phone"
                    value="{{ old('phone') }}"
                    required
                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-800 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                    placeholder="Pvz., +370 600 00000"
                >

                @error('phone')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Automobilio informacija --}}
            <div class="border-t border-slate-200 pt-6">
                <h2 class="text-xl font-bold text-slate-800">
                    Kliento automobilis
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Pasirinkite automobilį iš katalogo arba įveskite naują.
                </p>
            </div>

            <div>
                <label for="vehicle_mode" class="mb-2 block text-sm font-semibold text-slate-700">
                    Automobilio registravimo būdas
                </label>

                <select
                    id="vehicle_mode"
                    name="vehicle_mode"
                    required
                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                >
                    <option value="existing" {{ old('vehicle_mode', 'existing') === 'existing' ? 'selected' : '' }}>
                        Pasirinkti esamą automobilį
                    </option>
                    <option value="new" {{ old('vehicle_mode') === 'new' ? 'selected' : '' }}>
                        Sukurti naują automobilį
                    </option>
                </select>

                @error('vehicle_mode')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>


            {{-- Esamo automobilio pasirinkimas --}}
            <div id="existing-vehicle-fields">
                <label for="vehicle_id" class="mb-2 block text-sm font-semibold text-slate-700">
                    Automobilis iš katalogo
                </label>

                <select
                    id="vehicle_id"
                    name="vehicle_id"
                    class="w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                >
                    @include('components.vehicle-options')
                </select>

                @error('vehicle_id')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Naujo automobilio duomenys --}}
            <div id="new-vehicle-fields" class="hidden space-y-4">

                <div>
                    <label for="make" class="mb-2 block text-sm font-semibold text-slate-700">
                        Markė
                    </label>

                    <input
                        type="text"
                        id="make"
                        name="make"
                        value="{{ old('make') }}"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        placeholder="Pvz., BMW"
                    >

                    @error('make')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="model" class="mb-2 block text-sm font-semibold text-slate-700">
                        Modelis
                    </label>

                    <input
                        type="text"
                        id="model"
                        name="model"
                        value="{{ old('model') }}"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        placeholder="Pvz., 320d"
                    >

                    @error('model')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="year" class="mb-2 block text-sm font-semibold text-slate-700">
                        Pagaminimo metai
                    </label>

                    <input
                        type="number"
                        id="year"
                        name="year"
                        value="{{ old('year') }}"
                        min="1900"
                        max="{{ date('Y') + 1 }}"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        placeholder="Pvz., 2018"
                    >

                    @error('year')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="fuel_type" class="mb-2 block text-sm font-semibold text-slate-700">
                        Kuro tipas
                    </label>

                    <select
                        id="fuel_type"
                        name="fuel_type"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                    >
                        <option value="">Pasirinkite kuro tipą</option>
                        <option value="Petrol" {{ old('fuel_type') === 'Petrol' ? 'selected' : '' }}>Benzinas</option>
                        <option value="Diesel" {{ old('fuel_type') === 'Diesel' ? 'selected' : '' }}>Dyzelinas</option>
                        <option value="Hybrid" {{ old('fuel_type') === 'Hybrid' ? 'selected' : '' }}>Hibridas</option>
                        <option value="Electric" {{ old('fuel_type') === 'Electric' ? 'selected' : '' }}>Elektra</option>
                        <option value="LPG" {{ old('fuel_type') === 'LPG' ? 'selected' : '' }}>Dujos</option>
                    </select>

                    @error('fuel_type')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="engine_code" class="mb-2 block text-sm font-semibold text-slate-700">
                        Variklio kodas
                    </label>

                    <input
                        type="text"
                        id="engine_code"
                        name="engine_code"
                        value="{{ old('engine_code') }}"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        placeholder="Pvz., B47"
                    >
                </div>

                <div>
                    <label for="engine_displacement_cm3" class="mb-2 block text-sm font-semibold text-slate-700">
                        Variklio tūris (cm³)
                    </label>

                    <input
                        type="number"
                        id="engine_displacement_cm3"
                        name="engine_displacement_cm3"
                        value="{{ old('engine_displacement_cm3') }}"
                        min="1"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        placeholder="Pvz., 1995"
                    >
                </div>

                <div>
                    <label for="engine_power_kw" class="mb-2 block text-sm font-semibold text-slate-700">
                        Galia (kW)
                    </label>

                    <input
                        type="number"
                        id="engine_power_kw"
                        name="engine_power_kw"
                        value="{{ old('engine_power_kw') }}"
                        min="1"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        placeholder="Pvz., 140"
                    >
                </div>

                <div>
                    <label for="transmission_type" class="mb-2 block text-sm font-semibold text-slate-700">
                        Pavarų dėžė
                    </label>

                    <select
                        id="transmission_type"
                        name="transmission_type"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                    >
                        <option value="">Pasirinkite pavarų dėžę</option>
                        <option value="Manual" {{ old('transmission_type') === 'Manual' ? 'selected' : '' }}>Mechaninė</option>
                        <option value="Automatic" {{ old('transmission_type') === 'Automatic' ? 'selected' : '' }}>Automatinė</option>
                    </select>
                </div>
            </div>

            {{-- Konkretaus kliento automobilio duomenys --}}
            <div class="space-y-4 border-t border-slate-200 pt-6">
                <h3 class="text-lg font-bold text-slate-800">
                    Automobilio registracijos duomenys
                </h3>

                <div>
                    <label for="license_plate" class="mb-2 block text-sm font-semibold text-slate-700">
                        Valstybinis numeris
                    </label>

                    <input
                        type="text"
                        id="license_plate"
                        name="license_plate"
                        value="{{ old('license_plate') }}"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        placeholder="Pvz., ABC123"
                    >

                    @error('license_plate')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="vin" class="mb-2 block text-sm font-semibold text-slate-700">
                        VIN numeris
                    </label>

                    <input
                        type="text"
                        id="vin"
                        name="vin"
                        value="{{ old('vin') }}"
                        maxlength="100"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        placeholder="Automobilio identifikavimo numeris"
                    >

                    @error('vin')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="reg_cert_number" class="mb-2 block text-sm font-semibold text-slate-700">
                        Registracijos liudijimo numeris
                    </label>

                    <input
                        type="text"
                        id="reg_cert_number"
                        name="reg_cert_number"
                        value="{{ old('reg_cert_number') }}"
                        class="w-full rounded-lg border border-slate-300 px-4 py-3 text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                    >

                    @error('reg_cert_number')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Mygtukai --}}
            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 pt-5">
                <a href="{{ route('customers.index') }}"
                   class="rounded-lg border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    Atšaukti
                </a>

                <button
                    type="submit"
                    class="rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700"
                >
                    Išsaugoti klientą ir automobilį
                </button>
            </div>

        </form>
    </div>
@endsection
