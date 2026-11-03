<?php

namespace App\Console\Commands;

use App\Models\SavedSearch;
use App\Notifications\SearchAlert;
use Illuminate\Console\Command;

class SendSearchAlerts extends Command
{
    protected $signature = 'archiveit:search-alerts';
    protected $description = 'Email users about newly published papers that match their saved searches';

    public function handle(): int
    {
        $sent = 0;
        foreach (SavedSearch::where('alerts', true)->with('user')->lazyById(100) as $search) {
            $now = now();
            $papers = $search->matches()
                ->where('papers.published_at', '>', $search->last_checked_at ?? $search->created_at)
                ->orderByDesc('papers.published_at')->get(['papers.id', 'papers.title', 'papers.year']);
            if ($papers->isNotEmpty() && $search->user) {
                rescue(function () use ($search, $papers, &$sent) {
                    $search->user->notify(new SearchAlert($search, $papers));
                    $sent++;
                });
            }
            $search->forceFill(['last_checked_at' => $now])->save();
        }
        $this->info("Sent {$sent} alert email(s).");

        return self::SUCCESS;
    }
}
