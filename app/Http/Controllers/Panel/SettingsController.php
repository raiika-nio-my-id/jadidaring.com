<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminAudit;
use App\Services\ArticlePoll;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** /admin/pengaturan: site-wide reader-facing toggles. */
class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('panel.settings', [
            'pollOn' => ArticlePoll::enabled(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(['poll_enabled' => ['sometimes', 'boolean']]);

        $on = $request->boolean('poll_enabled');
        if ($on !== ArticlePoll::enabled()) {
            ArticlePoll::setEnabled($on);
            AdminAudit::log($request, 'poll.toggle', 'setting', ArticlePoll::SETTING, $on ? 'on' : 'off');
        }

        return back()->with('toast', $on
            ? 'Pengaturan disimpan. Polling pembaca tampil di artikel.'
            : 'Pengaturan disimpan. Polling pembaca disembunyikan. Data suara tetap tersimpan.');
    }
}
