
@extends('layouts.app')

@section('title', 'Pridėti automobilį')

@section('content')
    <div class="max-w-4xl mx-auto">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Pridėti automobilį</h1>
            <p class="mt-1 text-sm text-gray-600">
                Klientas: {{ $customer->name }}
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-lg bg-red-50 p-4 text-red-700">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('customers.vehicles.store', $customer->id) }}"
              class="space-y-6 rounded-xl bg-white p-6 shadow">
            @csrf

            <div>
                <label for="vehicle_mode" class="block text-sm font-medium text-gray-700">
                    Automobilio pasirinkimas
                </label>
                <select name="vehicle_mode" id="vehicle_mode"
                        class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm">
                    <option value="existing" {{ old('vehicle_mode', 'existing') === 'existing' ? 'selected' : '' }}>
                        Pasirinkti iš katalogo
                    </option>
                    <option value="new" {{ old('vehicle_mode') === 'new' ? 'selected' : '' }}>
                        Sukurti naują automobilį
                    </option>
                </select>
            </div>

            <div id="existing-vehicle-fields">
                <label for="vehicle_id" class="block text-sm font-medium text-gray-700">
                    Automobilis iš katalogo
                </label>

                <select name="vehicle_id" id="vehicle_id"
                        class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm">
                    @include('components.vehicle-options')
                </select>
            </div>

            <div id="new-vehicle-fields" class="hidden space-y-4">
                <h2 class="text-lg font-semibold text-gray-900">Naujo automobilio duomenys</h2>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="make" class="block text-sm font-medium text-gray-700">Markė</label>
                        <input type="text" name="make" id="make" value="{{ old('make') }}"
                               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label for="model" class="block text-sm font-medium text-gray-700">Modelis</label>
                        <input type="text" name="model" id="model" value="{{ old('model') }}"
                               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label for="year" class="block text-sm font-medium text-gray-700">Pagaminimo metai</label>
                        <input type="number" name="year" id="year" value="{{ old('year') }}"
                               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label for="fuel_type" class="block text-sm font-medium text-gray-700">Kuro tipas</label>
                        <select name="fuel_type" id="fuel_type"
                                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm">
                            <option value="">Pasirinkite</option>
                            @foreach (['Benzinas', 'Dyzelinas', 'Hibridas', 'Elektra', 'Dujos'] as $fuel)
                                <option value="{{ $fuel }}" {{ old('fuel_type') === $fuel ? 'selected' : '' }}>
                                    {{ $fuel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="engine_code" class="block text-sm font-medium text-gray-700">Variklio kodas</label>
                        <input type="text" name="engine_code" id="engine_code" value="{{ old('engine_code') }}"
                               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label for="engine_displacement_cm3" class="block text-sm font-medium text-gray-700">
                            Variklio tūris (cm³)
                        </label>
                        <input type="number" name="engine_displacement_cm3" id="engine_displacement_cm3"
                               value="{{ old('engine_displacement_cm3') }}"
                               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label for="engine_power_kw" class="block text-sm font-medium text-gray-700">
                            Galia (kW)
                        </label>
                        <input type="number" name="engine_power_kw" id="engine_power_kw"
                               value="{{ old('engine_power_kw') }}"
                               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label for="transmission_type" class="block text-sm font-medium text-gray-700">
                            Pavarų dėžė
                        </label>
                        <select name="transmission_type" id="transmission_type"
                                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm">
                            <option value="">Pasirinkite</option>
                            @foreach (['Mechaninė', 'Automatinė'] as $transmission)
                                <option value="{{ $transmission }}"
                                    {{ old('transmission_type') === $transmission ? 'selected' : '' }}>
                                    {{ $transmission }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="border-t border-gray-200 pt-6">
                <h2 class="mb-4 text-lg font-semibold text-gray-900">Automobilio registracijos duomenys</h2>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="vin" class="block text-sm font-medium text-gray-700">VIN kodas</label>
                        <input type="text" name="vin" id="vin" maxlength="17"
                               value="{{ old('vin') }}"
                               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label for="license_plate" class="block text-sm font-medium text-gray-700">
                            Valstybinis numeris
                        </label>
                        <input type="text" name="license_plate" id="license_plate"
                               value="{{ old('license_plate') }}"
                               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm">
                    </div>

                    <div>
                        <label for="reg_cert_number" class="block text-sm font-medium text-gray-700">
                            Registracijos liudijimo numeris
                        </label>
                        <input type="text" name="reg_cert_number" id="reg_cert_number"
                               value="{{ old('reg_cert_number') }}"
                               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between border-t border-gray-200 pt-6">
                <a href="{{ route('customers.index') }}"
                   class="text-sm font-medium text-gray-600 hover:text-gray-900">
                    Atgal
                </a>

                <button type="submit"
                        class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                    Išsaugoti automobilį
                </button>
            </div>
        </form>
    </div>
@endsection
