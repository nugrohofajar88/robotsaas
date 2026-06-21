<?php

namespace App\Http\Controllers;

use App\Support\Tenancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit(Tenancy $tenancy)
    {
        return view('settings', ['tenant' => $tenancy->current()]);
    }

    public function update(Request $request, Tenancy $tenancy): RedirectResponse
    {
        $data = $request->validate([
            'brand_name' => ['nullable', 'string', 'max:255'],
            'brand_description' => ['nullable', 'string', 'max:255'],
            'brand_persona' => ['nullable', 'string', 'max:1000'],
            'chat_persona' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['ai_paused'] = $request->boolean('ai_paused');

        $tenancy->current()->update($data);

        return redirect()->route('settings')->with('status', 'Pengaturan brand disimpan.');
    }
}
