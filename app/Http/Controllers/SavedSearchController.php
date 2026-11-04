<?php

namespace App\Http\Controllers;

use App\Models\SavedSearch;
use App\Models\User;
use App\Services\PaperSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SavedSearchController extends Controller
{
    public function store(Request $request)
    {
        $params = collect(PaperSearch::params((array) $request->input('params', [])))->except('sort')->all();
        abort_if(empty($params), 422, 'Search for something first.');
        $user = $request->user();
        abort_if($user->savedSearches()->count() >= 25, 422, 'You can keep up to 25 saved searches.');

        ksort($params);
        // Compared in PHP: Postgres cannot use = on json columns.
        if (! $user->savedSearches()->get()->contains(fn ($s) => collect($s->params)->sortKeys()->all() == $params)) {
            $user->savedSearches()->create(['params' => $params, 'name' => mb_substr(SavedSearch::describe($params), 0, 120), 'alerts' => true, 'last_checked_at' => now(), 'last_seen_at' => now()]);
            Cache::forget(User::alertsCacheKey($user->id));
        }

        return back()->with('status', 'Search saved. New papers that match it will show up on My library.');
    }

    /** Opening a saved search from My library marks its new papers as seen (clears its badge). */
    public function open(Request $request, SavedSearch $search)
    {
        abort_unless($search->user_id === $request->user()->id, 404);
        $search->update(['last_seen_at' => now()]);
        Cache::forget(User::alertsCacheKey($search->user_id));

        return redirect($search->url());
    }

    public function toggle(Request $request, SavedSearch $search)
    {
        abort_unless($search->user_id === $request->user()->id, 404);
        $search->update(['alerts' => ! $search->alerts, 'last_checked_at' => now()]);

        return back()->with('status', $search->alerts ? 'Email alerts turned on.' : 'Email alerts turned off.');
    }

    public function destroy(Request $request, SavedSearch $search)
    {
        abort_unless($search->user_id === $request->user()->id, 404);
        $search->delete();
        Cache::forget(User::alertsCacheKey($search->user_id));

        return back()->with('status', 'Saved search removed.');
    }
}
