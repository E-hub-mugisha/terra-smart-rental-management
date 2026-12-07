<?php

namespace App\Support\Translation;

/**
 * Interface translation for Kinyarwanda (brief §23).
 *
 * Most of Terra's pages are written in plain English Blade. Instead of wrapping
 * every phrase in __(), the TranslatePage middleware hands each HTML response
 * to this class, which swaps English text for Kinyarwanda using:
 *
 *  - lang/rw.json           exact phrases ("Save changes" => "Bika impinduka")
 *  - lang/rw-patterns.php   phrases with names, numbers or dates in them
 *
 * Text inside <script>, <style>, <textarea>, <pre> and <code> is left alone,
 * as are form values typed by users. Anything without a translation stays in
 * English, so a missing phrase never breaks a page.
 */
class Translator
{
    /** @var array<string, array<string, string>> */
    private static array $dictionaries = [];

    /** @var array<string, array<string, string>> */
    private static array $patterns = [];

    /** Phrases seen without a translation during this request (for lang:missing). */
    private array $missing = [];

    private const ATTRIBUTES = ['placeholder', 'title', 'aria-label', 'alt', 'data-bs-title', 'data-confirm', 'data-bs-original-title'];

    private const SKIP_TAGS = ['script', 'style', 'textarea', 'pre', 'code', 'svg'];

    public function __construct(private string $locale = 'rw')
    {
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function enabled(): bool
    {
        return $this->locale !== 'en' && $this->dictionary() !== [];
    }

    /* ------------------------------------------------------------------
     |  Plain text
     * ------------------------------------------------------------------ */

    /** Translate one phrase, keeping surrounding whitespace. Unknown phrases come back unchanged. */
    public function text(?string $text): ?string
    {
        if ($text === null || $this->locale === 'en' || ! preg_match('/[A-Za-z]{2}/', $text)) {
            return $text;
        }

        preg_match('/^(\s*)(.*?)(\s*)$/su', $text, $m);
        [$lead, $core, $trail] = [$m[1], $m[2], $m[3]];

        $translated = $this->phrase($core);

        return $translated === null ? $text : $lead . $translated . $trail;
    }

    /**
     * "Kigali, Rwanda · Find a rental" / "Properties for rent | Terra": translate
     * each piece between visual separators when the whole is not a known phrase.
     */
    private function segments(string $core): ?string
    {
        $pieces = preg_split('/([\s\x{00A0}]+[·|•—–][\s\x{00A0}]+)/u', $core, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (count($pieces) < 3) {
            return null;
        }

        $changed = false;
        foreach ($pieces as $i => $piece) {
            if ($i % 2 === 0 && ($done = $this->quietly($piece)) !== null) {
                $pieces[$i] = $done;
                $changed = true;
            }
        }

        return $changed ? implode('', $pieces) : null;
    }

    private function phrase(string $core): ?string
    {
        $key = preg_replace('/\s+/u', ' ', trim($core));
        if ($key === '' || ! preg_match('/[A-Za-z]{2}/', $key)) {
            return null;
        }
        $dict = $this->dictionary();

        if (isset($dict[$key])) {
            return $dict[$key];
        }

        // "Status:" / "Next →" / "(optional)" — translate the words, keep the punctuation around them.
        if (preg_match('/^([(\[«"\'“‘•·←→]*\s*)(.*?)(\s*[:.!?,;)\]»"\'”’…*→←]*)$/u', $key, $p) && $p[2] !== $key && $p[2] !== '') {
            if (isset($dict[$p[2]])) {
                return $p[1] . $dict[$p[2]] . $p[3];
            }
        }

        // Same phrase with different capitalisation ("PENDING", "pending", "Pending").
        foreach ([ucfirst(strtolower($key)), strtolower($key), ucwords(strtolower($key))] as $variant) {
            if ($variant !== $key && isset($dict[$variant])) {
                return $this->matchCase($key, $dict[$variant]);
            }
        }

        if (($split = $this->segments($key)) !== null) {
            return $split;
        }

        foreach ($this->patterns() as $regex => $replacement) {
            if (! preg_match($regex, $key, $groups)) {
                continue;
            }
            $any = false;
            $result = preg_replace_callback('/\{(\d+)\}/', function ($g) use ($groups, &$any) {
                $value = $groups[(int) $g[1]] ?? '';

                // Captured pieces can themselves be translatable ("Status: Pending").
                $done = $this->quietly($value);
                $any = $any || $done !== null;

                return $done ?? $value;
            }, $replacement);

            // A purely structural pattern ("{1} ({2})") only counts when a piece was translated.
            $structural = ! preg_match('/[A-Za-z]/', preg_replace('/\{\d+\}/', '', $replacement));
            if ($structural && ! $any) {
                continue;
            }

            return $result;
        }

        $this->missing[$key] = true;

        return null;
    }

    /** Translate a piece of a larger text without reporting it as missing (it is often a name or amount). */
    private function quietly(string $piece): ?string
    {
        $before = $this->missing;
        $done = $this->phrase($piece);
        $this->missing = $before;

        return $done;
    }

    private function matchCase(string $original, string $translated): string
    {
        if ($original === mb_strtoupper($original)) {
            return mb_strtoupper($translated);
        }
        if ($original === mb_strtolower($original)) {
            return mb_strtolower($translated);
        }

        return $translated;
    }

    /* ------------------------------------------------------------------
     |  HTML documents
     * ------------------------------------------------------------------ */

    public function html(string $html): string
    {
        if (! $this->enabled()) {
            return $html;
        }

        $parts = preg_split('/(<!--.*?-->|<[^>]+>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        $skip = null;      // tag name we are inside of and must not translate
        $jsonData = false; // inside <script type="application/json" data-translate>

        foreach ($parts as $i => $part) {
            if ($part === '') {
                continue;
            }

            if ($part[0] === '<') {
                if (str_starts_with($part, '<!--')) {
                    continue;
                }
                if (preg_match('#^</\s*([a-z0-9]+)#i', $part, $close)) {
                    if ($skip && strtolower($close[1]) === $skip) {
                        $skip = null;
                        $jsonData = false;
                    }
                    continue;
                }
                if ($skip) {
                    continue;
                }
                if (preg_match('#^<\s*([a-z0-9]+)#i', $part, $open)) {
                    $tag = strtolower($open[1]);
                    if (in_array($tag, self::SKIP_TAGS, true) && ! str_ends_with(rtrim($part, " \t\n"), '/>')) {
                        $skip = $tag;
                        $jsonData = $tag === 'script' && str_contains($part, 'data-translate');
                    }
                    $parts[$i] = $this->tag($part, $tag);
                }
                continue;
            }

            if ($jsonData) {
                $parts[$i] = $this->json($part);
            } elseif (! $skip) {
                $parts[$i] = $this->htmlText($part);
            }
        }

        return implode('', $parts);
    }

    private function htmlText(string $text): string
    {
        if (! preg_match('/[A-Za-z]{2}/', $text)) {
            return $text;
        }
        $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $translated = $this->text($decoded);

        return $translated === $decoded ? $text : htmlspecialchars($translated, ENT_NOQUOTES, 'UTF-8', false);
    }

    private function tag(string $tag, string $name): string
    {
        $attributes = self::ATTRIBUTES;
        // Button-like inputs show their value as the label.
        if ($name === 'input' && preg_match('/\btype\s*=\s*["\']?(submit|button|reset)/i', $tag)) {
            $attributes[] = 'value';
        }

        $tag = preg_replace_callback(
            '/\b(' . implode('|', array_map('preg_quote', $attributes)) . ')\s*=\s*"([^"]*)"/i',
            fn ($m) => $m[1] . '="' . $this->attribute($m[2]) . '"',
            $tag
        );

        // Confirmation prompts: onsubmit="return confirm('Delete this tenant?')"
        if (stripos($tag, 'confirm(') !== false) {
            $tag = preg_replace_callback(
                "/confirm\(\s*'((?:[^'\\\\]|\\\\.)*)'\s*\)/",
                function ($m) {
                    $plain = html_entity_decode(str_replace("\\'", "'", $m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $translated = $this->text($plain);
                    if ($translated === $plain) {
                        return $m[0];
                    }

                    return "confirm('" . htmlspecialchars(addslashes($translated), ENT_QUOTES, 'UTF-8') . "')";
                },
                $tag
            );
        }

        return $tag;
    }

    private function attribute(string $value): string
    {
        if (! preg_match('/[A-Za-z]{2}/', $value)) {
            return $value;
        }
        $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $translated = $this->text($decoded);

        return $translated === $decoded ? $value : htmlspecialchars($translated, ENT_QUOTES, 'UTF-8', false);
    }

    /** JSON blobs marked data-translate (toast messages): translate every string value. */
    private function json(string $json): string
    {
        $data = json_decode($json, true);
        if (! is_array($data)) {
            return $json;
        }
        array_walk_recursive($data, function (&$value, $key) {
            if (is_string($value) && ! in_array($key, ['url', 'tone', 'icon', 'id'], true)) {
                $value = $this->text($value);
            }
        });

        return json_encode($data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
    }

    /* ------------------------------------------------------------------
     |  Dictionaries
     * ------------------------------------------------------------------ */

    /** @return array<string, string> */
    public function dictionary(): array
    {
        if (! isset(self::$dictionaries[$this->locale])) {
            $file = lang_path($this->locale . '.json');
            $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];
            self::$dictionaries[$this->locale] = is_array($data) ? array_filter($data, fn ($v) => is_string($v) && $v !== '') : [];
        }

        return self::$dictionaries[$this->locale];
    }

    /** @return array<string, string> regex => replacement with {1}, {2} for captured groups */
    public function patterns(): array
    {
        if (! isset(self::$patterns[$this->locale])) {
            $file = lang_path($this->locale . '-patterns.php');
            self::$patterns[$this->locale] = is_file($file) ? (array) require $file : [];
        }

        return self::$patterns[$this->locale];
    }

    /** @return list<string> */
    public function missing(): array
    {
        return array_keys($this->missing);
    }

    /** For tests and after editing the language files. */
    public static function flush(): void
    {
        self::$dictionaries = [];
        self::$patterns = [];
    }
}
