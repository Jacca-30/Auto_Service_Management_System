<option value="">Pasirinkite automobilį</option>

@foreach ($vehicles as $vehicle)
<option
    value="{{ $vehicle->id }}"
    {{ (string) old('vehicle_id') === (string) $vehicle->id ? 'selected' : '' }}
>
{{ $vehicle->make }} {{ $vehicle->model }}
| {{ $vehicle->year ?? 'Metai nenurodyti' }}
| {{ $vehicle->fuel_type ?? 'Kuras nenurodytas' }}
| {{ $vehicle->engine_code ?? 'Variklis nenurodytas' }}
| {{ $vehicle->engine_displacement_cm3 ? $vehicle->engine_displacement_cm3 . ' cm³' : 'Tūris nenurodytas' }}
| {{ $vehicle->engine_power_kw ? $vehicle->engine_power_kw . ' kW' : 'Galia nenurodyta' }}
| {{ $vehicle->transmission_type ?? 'Pavarų dėžė nenurodyta' }}
</option>
@endforeach
