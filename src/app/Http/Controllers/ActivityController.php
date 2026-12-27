<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index()
    {
        return view('users.activity', ['logs' => ActivityLog::with('user')->latest()->paginate(15)]);
    }

    public function destroy(ActivityLog $log)
    {
        $log->delete();
        return back()->with('success', __('Entrée du journal supprimée.'));
    }

    public function clear(Request $r)
    {
        ActivityLog::query()->delete();
        ActivityLog::record("Journal d'activité vidé");
        return back()->with('success', __("Journal d'activité vidé."));
    }
}
