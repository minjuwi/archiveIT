<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Keyword;
use App\Models\Paper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Clean up keywords: rename, merge duplicates ("Internet of Things" into "IoT"), delete unused.
 * Authors have no page here: the public Authors page groups them by paper, and a wrong name is fixed by editing the paper.
 */
class TaxonomyController extends Controller
{
    /** kind => [model, pivot table, pivot column, singular label] */
    private const KINDS = [
        'keywords' => [Keyword::class, 'keyword_paper', 'keyword_id', 'keyword'],
    ];

    public function index(Request $request, string $kind)
    {
        [$model, , , $label] = self::KINDS[$kind];
        $term = trim((string) $request->query('q', ''));
        $items = $model::withCount('papers')
            ->when($term !== '', fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', [Paper::needle($term)]))
            ->orderBy('name')->paginate(50)->withQueryString();

        return view('admin.taxonomy', [
            'kind' => $kind, 'label' => $label, 'items' => $items, 'term' => $term,
            'all' => $model::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function rename(Request $request, string $kind, int $id)
    {
        [$model, , , $label] = self::KINDS[$kind];
        $item = $model::findOrFail($id);
        $name = trim($request->validate(['name' => 'required|string|max:255'])['name']);
        $slug = Str::slug($name) ?: substr(sha1($name), 0, 12);
        if ($model::where('slug', $slug)->where('id', '!=', $item->id)->exists()) {
            return back()->withErrors(['name' => "Another {$label} already uses that name. Merge them instead."]);
        }
        $old = $item->name;
        $item->update(['name' => $name, 'slug' => $slug]);
        AuditLog::record("{$label}.renamed", $item, "{$old} → {$name}");

        return back()->with('status', ucfirst($label) . ' renamed.');
    }

    /** Move every paper from $id onto the target, then delete $id. */
    public function merge(Request $request, string $kind, int $id)
    {
        [$model, $pivot, $col, $label] = self::KINDS[$kind];
        $from = $model::findOrFail($id);
        $name = trim($request->validate(['into' => 'required|string|max:255'], ['into.required' => "Type the {$label} to merge into."])['into']);
        $into = $model::where('name', $name)->first();
        if (! $into || $into->is($from)) {
            return back()->withErrors(['name' => $into ? "Pick a different {$label} to merge into." : "No {$label} is called “{$name}”. Pick one from the suggestions."]);
        }

        DB::transaction(function () use ($pivot, $col, $from, $into) {
            $already = DB::table($pivot)->where($col, $into->id)->pluck('paper_id');
            DB::table($pivot)->where($col, $from->id)->whereNotIn('paper_id', $already)->update([$col => $into->id]);
            DB::table($pivot)->where($col, $from->id)->delete(); // papers that had both
            $from->delete();
        });
        AuditLog::record("{$label}.merged", $into, "{$from->name} → {$into->name}");

        return back()->with('status', "Merged “{$from->name}” into “{$into->name}”.");
    }

    public function destroy(string $kind, int $id)
    {
        [$model, , , $label] = self::KINDS[$kind];
        $item = $model::withCount('papers')->findOrFail($id);
        if ($item->papers_count > 0) {
            return back()->withErrors(['name' => "“{$item->name}” is used by {$item->papers_count} paper(s). Merge it into another {$label} instead."]);
        }
        AuditLog::record("{$label}.deleted", $item, $item->name);
        $item->delete();

        return back()->with('status', ucfirst($label) . ' deleted.');
    }
}
