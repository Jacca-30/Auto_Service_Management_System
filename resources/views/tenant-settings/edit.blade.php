@extends('layouts.app')

@section('title', 'Autoserviso nustatymai')

@section('content')
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-6 text-2xl font-bold">
            Autoserviso nustatymai
        </h1>

        <div class="rounded-xl bg-white p-6 shadow-sm">
            <h2 class="mb-5 text-lg font-semibold">
                Kainodaros nustatymai
            </h2>

            <form method="POST"
                  action="{{ route('settings.update') }}"
                  class="space-y-6">
                @csrf
                @method('PATCH')

                <div>
                    <label for="hourly_rate"
                           class="mb-2 block text-sm font-medium">
                        Darbo valandos įkainis (€/val.)
                    </label>

                    <input type="number"
                           id="hourly_rate"
                           name="hourly_rate"
                           step="0.01"
                           min="0.01"
                           max="10000"
                           value="{{ old('hourly_rate', $tenant->hourly_rate) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2"
                           required>

                    @error('hourly_rate')
                    <p class="mt-1 text-sm text-red-600">
                        {{ $message }}
                    </p>
                    @enderror
                </div>

                <div>
                    <label for="markup_percentage"
                           class="mb-2 block text-sm font-medium">
                        Detalių ir medžiagų antkainis (%)
                    </label>

                    <input type="number"
                           id="markup_percentage"
                           name="markup_percentage"
                           step="0.01"
                           min="0"
                           max="999.99"
                           value="{{ old('markup_percentage', $tenant->markup_percentage) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2"
                           required>

                    @error('markup_percentage')
                    <p class="mt-1 text-sm text-red-600">
                        {{ $message }}
                    </p>
                    @enderror
                </div>

                <button type="submit"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700">
                    Išsaugoti nustatymus
                </button>
            </form>
        </div>
    </div>
@endsection
