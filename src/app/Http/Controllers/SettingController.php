<?php

namespace App\Http\Controllers;

use App\Models\{ActivityLog, Setting};
use Illuminate\Http\Request;

class SettingController extends Controller
{
    private const KEYS = ['cabinet_nom', 'cabinet_email', 'cabinet_telephone', 'cabinet_adresse', 'langue_defaut'];

    public function show()
    {
        return view('settings.show', ['s' => collect(self::KEYS)->mapWithKeys(fn($k) => [$k => Setting::get($k)])]);
    }

    public function update(Request $r)
    {
        $d = $r->validate([
            'cabinet_nom' => 'required|string|max:150', 'cabinet_email' => 'nullable|email', 'cabinet_telephone' => 'nullable|string|max:30',
            'cabinet_adresse' => 'nullable|string|max:255', 'langue_defaut' => 'required|in:fr,ar,en',
        ]);
        foreach ($d as $k => $v) Setting::put($k, $v);
        ActivityLog::record('Paramètres généraux mis à jour');
        return back()->with('success', __('Paramètres enregistrés.'));
    }
}
