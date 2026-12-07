<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Lists English phrases shown on pages that have no Kinyarwanda translation yet.
 * Phrases are collected while browsing Terra in Kinyarwanda with APP_DEBUG=true.
 * Add them to lang/rw.json (or a pattern to lang/rw-patterns.php), then run with --clear.
 */
class LangMissing extends Command
{
    protected $signature = 'lang:missing {locale=rw} {--json : Print as a JSON object ready to paste into lang/<locale>.json} {--clear : Forget the collected list}';

    protected $description = 'List page text that is still untranslated';

    public function handle(): int
    {
        $file = storage_path('framework/lang-missing-' . $this->argument('locale') . '.json');

        if ($this->option('clear')) {
            @unlink($file);
            $this->info('Cleared the list of missing phrases.');

            return self::SUCCESS;
        }

        $missing = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
        $dictionary = json_decode((string) @file_get_contents(lang_path($this->argument('locale') . '.json')), true) ?: [];
        $missing = array_diff_key($missing, $dictionary);
        arsort($missing);

        if (! $missing) {
            $this->info('Nothing missing. Browse Terra in this language with APP_DEBUG=true to collect phrases.');

            return self::SUCCESS;
        }

        if ($this->option('json')) {
            $this->line(json_encode(array_fill_keys(array_keys($missing), ''), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        $this->table(['Times seen', 'Phrase'], collect($missing)->map(fn ($n, $p) => [$n, $p])->values()->all());

        return self::SUCCESS;
    }
}
