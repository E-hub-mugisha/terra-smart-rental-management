<?php

namespace App\Http\Middleware;

use App\Support\Translation\Translator;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * When the visitor reads Terra in Kinyarwanda, translate the whole HTML page
 * on its way out, so every screen changes language, not just the menus.
 * Runs after SetLocale has picked the language.
 */
class TranslatePage
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $locale = app()->getLocale();
        if ($locale === 'en'
            || $response instanceof BinaryFileResponse
            || $response instanceof StreamedResponse
            || ! str_contains((string) $response->headers->get('Content-Type', 'text/html'), 'text/html')) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content) || $content === '') {
            return $response;
        }

        $translator = new Translator($locale);
        $response->setContent($translator->html($content));
        $this->rememberMissing($translator);

        return $response;
    }

    /** In development, collect untranslated phrases so `php artisan lang:missing` can list them. */
    private function rememberMissing(Translator $translator): void
    {
        if (! config('app.debug') || app()->runningUnitTests() || ! $translator->missing()) {
            return;
        }

        try {
            $file = storage_path('framework/lang-missing-' . $translator->locale() . '.json');
            $known = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
            foreach ($translator->missing() as $phrase) {
                $known[$phrase] = ($known[$phrase] ?? 0) + 1;
            }
            file_put_contents($file, json_encode($known, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        } catch (\Throwable $e) {
            Log::debug('Could not record missing translations: ' . $e->getMessage());
        }
    }
}
