<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    private function company(): Company
    {
        return Auth::user()->company;
    }

    public function index()
    {
        $company = $this->company();
        return view('settings.index', compact('company'));
    }

    public function update(Request $request)
    {
        $company = $this->company();

        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'ruc'             => 'nullable|string|max:20',
            'address'         => 'nullable|string|max:500',
            'phone'           => 'nullable|string|max:30',
            'email'           => 'nullable|email|max:255',
            'currency'        => 'required|string|max:10',
            'currency_symbol' => 'required|string|max:5',
            'logo'            => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'whatsapp'        => 'nullable|string|max:20',
            'facebook'        => 'nullable|string|max:255',
            'instagram'       => 'nullable|string|max:255',
            'website'         => 'nullable|url|max:255',
            'invoice_footer'  => 'nullable|string|max:500',
            'tax_rate'        => 'nullable|numeric|min:0|max:100',
            'invoice_prefix'  => 'nullable|string|max:10',
        ]);

        if ($request->hasFile('logo')) {
            if ($company->logo) {
                Storage::disk('public')->delete($company->logo);
            }
            $validated['logo'] = $request->file('logo')->store('logos', 'public');
        }

        $company->update($validated);

        return back()->with('success', 'Configuración guardada exitosamente.');
    }

    public function deleteLogo()
    {
        $company = $this->company();
        if ($company->logo) {
            Storage::disk('public')->delete($company->logo);
            $company->update(['logo' => null]);
        }
        return back()->with('success', 'Logo eliminado.');
    }
}
