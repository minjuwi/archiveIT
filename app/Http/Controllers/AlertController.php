<?php

namespace App\Http\Controllers;

use App\Models\SearchAlert;
use App\Services\PaperSearch;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function index()
    {
        return view('alerts', ['alerts' => auth()->user()->alerts()->latest()->get()]);
    }

    public function store(Request $request)
    {
        $params = collect(PaperSearch::params($request))->except('sort')->all();
        if (! $params) {
            return back()->with('status', 'Search for something first, then create an alert from the results.');
        }
        auth()->user()->alerts()->create(['params' => $params]);

        return redirect()->route('alerts.index')->with('status', 'Alert created. You will be emailed when a matching paper is published.');
    }

    public function destroy(SearchAlert $alert)
    {
        abort_unless($alert->user_id === auth()->id(), 403);
        $alert->delete();

        return back()->with('status', 'Alert removed.');
    }
}
