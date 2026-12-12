<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TenantSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        $tenant = Tenant::findOrFail(
            $request->user()->tenant_id
        );

        return view('tenant-settings.edit', compact('tenant'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hourly_rate' => ['required', 'numeric', 'gt:0', 'max:10000', 'decimal:0,2'],
            'markup_percentage' => ['required', 'numeric', 'min:0', 'max:999.99', 'decimal:0,2'],
        ]);

        $tenant = Tenant::findOrFail(
            $request->user()->tenant_id
        );

        $tenant->update($validated);

        return back()->with(
            'success',
            'Autoserviso nustatymai sėkmingai atnaujinti.'
        );
    }
}
