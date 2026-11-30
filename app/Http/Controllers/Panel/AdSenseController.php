<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminAudit;
use App\Support\AdSense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** /admin/iklan: show or hide Google AdSense ads for readers. Verification (ads.txt + meta) is not affected. */
class AdSenseController extends Controller
{
    public function edit(): View
    {
        return view('panel.adsense', [
            'pubId' => AdSense::pubId(),
            'adsOn' => AdSense::adsOn(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(['ads_enabled' => ['sometimes', 'boolean']]);
        $on = $request->boolean('ads_enabled');
        AdSense::setAdsOn($on);
        AdminAudit::log($request, 'adsense.toggle', 'setting', AdSense::SETTING, $on ? 'on' : 'off');

        return back()->with('toast', $on ? 'Iklan Google AdSense diaktifkan.' : 'Iklan Google AdSense dimatikan.');
    }
}
