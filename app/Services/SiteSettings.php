<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Switches an admin can flip on Admin > Settings. Each one overrides a config value;
 * the .env value is the default until the admin saves a choice.
 */
class SiteSettings
{
    public const OPTIONS = [
        'submissions' => [
            'config' => 'archiveit.submissions',
            'label' => 'Student submissions',
            'help' => 'Students can send their papers in from "My submissions"; librarians review and publish them.',
        ],
        'pdf_requires_login' => [
            'config' => 'archiveit.pdf_requires_login',
            'label' => 'Full PDFs need an account',
            'help' => 'Visitors can read titles and abstracts; opening a full PDF needs signing in. Papers can still be set to "Anyone" one by one.',
        ],
        'watermark' => [
            'config' => 'archiveit.watermark',
            'label' => 'Stamp the reader\'s name on PDFs',
            'help' => 'Every page of a PDF a signed-in user opens shows "Downloaded by <name> on <date>" along the bottom.',
        ],
    ];

    /** Saved choices from the settings table, put over the config values for this request. */
    public static function apply(): void
    {
        try {
            $saved = DB::table('settings')->whereIn('key', array_keys(self::OPTIONS))->pluck('value', 'key');
        } catch (\Throwable) {
            return; // table not there yet (before migrating): keep the .env values
        }
        foreach ($saved as $key => $value) {
            config([self::OPTIONS[$key]['config'] => $value === '1']);
        }
    }

    public static function current(): array
    {
        return collect(self::OPTIONS)->map(fn ($o) => (bool) config($o['config']))->all();
    }

    public static function save(array $values): array
    {
        $changed = [];
        foreach (self::OPTIONS as $key => $o) {
            $new = (bool) ($values[$key] ?? false);
            if ($new !== (bool) config($o['config'])) {
                $changed[] = $o['label'] . ($new ? ' on' : ' off');
            }
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $new ? '1' : '0', 'updated_at' => now(), 'created_at' => now()]);
            config([$o['config'] => $new]);
        }

        return $changed;
    }
}
