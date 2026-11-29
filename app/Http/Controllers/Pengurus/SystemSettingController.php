<?php

namespace App\Http\Controllers\Pengurus;

use App\Http\Controllers\Controller;
use App\Models\CooperativeSetting;
use App\Services\CooperativeIdentity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemSettingController extends Controller
{
    public function edit(CooperativeIdentity $identity): View
    {
        return view('pengurus.settings.system', ['settings' => $identity->current()]);
    }

    public function update(Request $request, CooperativeIdentity $identity): RedirectResponse
    {
        $maxPenaltyValue = $request->input('late_penalty_mode') === 'persentase'
            ? 100
            : 9999999999999.99;

        $validated = $request->validate([
            'default_loan_interest_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'late_penalty_mode' => ['required', 'in:nominal,persentase'],
            'late_penalty_value' => ['required', 'numeric', 'min:0', 'max:' . $maxPenaltyValue],
        ]);

        $settings = CooperativeSetting::query()->firstOrNew(['id' => 1]);
        $settings->id = 1;
        $settings->fill($validated);
        $settings->save();
        $identity->forget();

        return back()->with('success', 'Pengaturan sistem berhasil diperbarui.');
    }
}
