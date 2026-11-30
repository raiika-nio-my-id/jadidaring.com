<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminAudit;
use App\Support\AdSense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** /admin/iklan: show or hide Google AdSense ads for readers, and the ad unit id of each manual slot. Verification (ads.txt + meta) is not affected. */
class AdSenseController extends Controller
{
    public function edit(): View
    {
        return view('panel.adsense', [
            'pubId' => AdSense::pubId(),
            'adsOn' => AdSense::adsOn(),
            'slots' => AdSense::SLOTS,
            'slotIds' => AdSense::slotIds(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = ['ads_enabled' => ['sometimes', 'boolean'], 'slots' => ['sometimes', 'array']];
        foreach (array_keys(AdSense::SLOTS) as $slot) {
            $rules['slots.'.$slot] = ['nullable', 'string', 'regex:'.AdSense::SLOT_PATTERN];
        }
        $request->validate($rules, ['slots.*.regex' => 'ID unit iklan harus berupa 8–20 digit angka (contoh: 1234567890).']);

        $on = $request->boolean('ads_enabled');
        if ($on !== AdSense::adsOn()) {
            AdSense::setAdsOn($on);
            AdminAudit::log($request, 'adsense.toggle', 'setting', AdSense::SETTING, $on ? 'on' : 'off');
        }

        if ($request->has('slots')) {
            $before = AdSense::slotIds();
            $changed = [];
            foreach (array_keys(AdSense::SLOTS) as $slot) {
                $id = trim((string) $request->input('slots.'.$slot, ''));
                if ($id !== $before[$slot]) {
                    $changed[$slot] = $id;
                }
            }
            if ($changed !== []) {
                AdSense::setSlotIds($changed);
                foreach ($changed as $slot => $id) {
                    AdminAudit::log($request, 'adsense.slot', 'setting', AdSense::slotSettingKey($slot), $id === '' ? 'cleared' : $id);
                }
            }
        }

        return back()->with('toast', $on ? 'Pengaturan iklan disimpan. Iklan Google AdSense aktif.' : 'Pengaturan iklan disimpan. Iklan Google AdSense mati.');
    }
}
