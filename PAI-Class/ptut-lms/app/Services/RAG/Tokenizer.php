<?php

declare(strict_types=1);

namespace App\Services\RAG;

/**
 * Bilingual tokenizer for English and Urdu course material.
 *
 * Why this exists rather than MongoDB's $text index:
 *
 * MongoDB's text index supports 15 European languages. Urdu is not among
 * them — creating an index with default_language "urdu" is rejected outright
 * by the server. The only fallback MongoDB offers is default_language "none",
 * which switches off stemming and stop-word removal for *English* too, and
 * still does nothing about Urdu's real problem: the same word can be written
 * with several different Unicode codepoints.
 *
 * Urdu is written in Arabic script, and the same letter has multiple
 * encodings in circulation depending on whether the text was typed on an
 * Arabic keyboard, an Urdu keyboard, or copied out of a PDF:
 *
 *   Yeh    ي (U+064A, Arabic)  vs  ی (U+06CC, Farsi/Urdu)
 *   Heh    ه (U+0647, Arabic)  vs  ہ (U+06C1, Heh Goal)
 *   Kaf    ك (U+0643, Arabic)  vs  ک (U+06A9, Keheh)
 *
 * Without normalisation, a lecture PDF typed with Arabic codepoints simply
 * will not match a student's query typed on an Urdu keyboard, even for a
 * literally identical word. Normalising these to a single canonical form is
 * the single highest-impact thing we can do for Urdu recall.
 *
 * Diacritics (aerab) are stripped for the same reason: they are optional in
 * written Urdu, so indexing them makes matching depend on whether whoever
 * typed the slide bothered to include them.
 */
final class Tokenizer
{
    /** Codepoint ranges that indicate Arabic-script (and therefore Urdu) text. */
    private const ARABIC_SCRIPT = '\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}';

    /**
     * Canonical letter forms. Maps the variants that appear in real documents
     * onto the single form we index and query against.
     */
    private const URDU_LETTER_MAP = [
        // Yeh family
        "\u{064A}" => "\u{06CC}", // ARABIC YEH        -> FARSI YEH
        "\u{06D2}" => "\u{06CC}", // YEH BARREE        -> FARSI YEH
        "\u{06D3}" => "\u{06CC}", // YEH BARREE + HAMZA
        "\u{0649}" => "\u{06CC}", // ALEF MAKSURA
        "\u{0626}" => "\u{06CC}", // YEH WITH HAMZA
        // Heh family
        "\u{0647}" => "\u{06C1}", // ARABIC HEH        -> HEH GOAL
        "\u{06C3}" => "\u{06C1}", // TEH MARBUTA GOAL
        "\u{0629}" => "\u{06C1}", // TEH MARBUTA
        "\u{06C2}" => "\u{06C1}", // HEH GOAL + HAMZA
        // Kaf family
        "\u{0643}" => "\u{06A9}", // ARABIC KAF        -> KEHEH
        // Alef family
        "\u{0623}" => "\u{0627}", // ALEF WITH HAMZA ABOVE
        "\u{0625}" => "\u{0627}", // ALEF WITH HAMZA BELOW
        "\u{0622}" => "\u{0627}", // ALEF WITH MADDA
        "\u{0671}" => "\u{0627}", // ALEF WASLA
        // Misc
        "\u{06BA}" => "\u{0646}", // NOON GHUNNA       -> NOON
    ];

    /**
     * Frequent Urdu function words. Indexing these wastes space and dilutes
     * BM25 scoring, exactly as "the" and "and" do in English.
     */
    private const URDU_STOPWORDS = [
        'کا', 'کی', 'کے', 'کو', 'سے', 'میں', 'پر', 'اور', 'یہ', 'وہ', 'ہے', 'ہیں',
        'تھا', 'تھے', 'تھی', 'ہو', 'ہوا', 'ہوئے', 'ہوتی', 'ہوتا', 'کر', 'کرنے',
        'کرتا', 'کرتی', 'گیا', 'گئی', 'گئے', 'نے', 'بھی', 'تو', 'جو', 'کہ', 'نہ',
        'نہیں', 'ایک', 'اس', 'ان', 'اپنے', 'اپنی', 'لیے', 'لئے', 'ساتھ', 'طور',
        'جب', 'تک', 'یا', 'مگر', 'لیکن', 'اگر', 'پھر', 'ابھی', 'صرف',
    ];

    private const ENGLISH_STOPWORDS = [
        'a', 'an', 'and', 'are', 'as', 'at', 'be', 'been', 'but', 'by', 'can',
        'do', 'does', 'for', 'from', 'had', 'has', 'have', 'he', 'her', 'his',
        'how', 'i', 'if', 'in', 'into', 'is', 'it', 'its', 'may', 'not', 'of',
        'on', 'or', 'our', 'she', 'so', 'such', 'than', 'that', 'the', 'their',
        'them', 'then', 'there', 'these', 'they', 'this', 'to', 'was', 'we',
        'were', 'what', 'when', 'which', 'who', 'will', 'with', 'would', 'you',
        'your',
    ];

    /**
     * Split text into normalised, indexable terms.
     *
     * @param bool $keepStopwords Retrieval keeps them out; snippet
     *                            highlighting sometimes wants them.
     * @return array<int, string>
     */
    public function tokenize(string $text, bool $keepStopwords = false): array
    {
        $text = $this->normalize($text);

        // Split on anything that is not a letter, digit, or intra-word mark.
        // Keeping "." and "+" attached lets "3.5" and "c++" survive as terms.
        $parts = preg_split(
            '/[^\p{L}\p{N}' . self::ARABIC_SCRIPT . '.+#_-]+/u',
            $text,
            -1,
            PREG_SPLIT_NO_EMPTY,
        ) ?: [];

        $tokens = [];
        foreach ($parts as $part) {
            $part = trim($part, ".-_+#");
            if ($part === '') {
                continue;
            }

            $isUrdu = $this->isArabicScript($part);

            // Single Latin characters carry almost no signal; single Urdu
            // characters can be meaningful words, so only filter the former.
            // Digits are always kept — "chapter 5" and "O(n)" depend on them.
            if (!$isUrdu && mb_strlen($part) < 2 && !ctype_digit($part)) {
                continue;
            }

            if (!$keepStopwords && $this->isStopword($part, $isUrdu)) {
                continue;
            }

            $tokens[] = $isUrdu ? $part : $this->stemEnglish($part);
        }

        return $tokens;
    }

    /**
     * Fold away the encoding differences that would otherwise cause identical
     * words to be treated as different terms.
     */
    public function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');

        // Strip Arabic diacritics / aerab, which are optional in written Urdu.
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u', '', $text) ?? $text;

        // Zero-width non-joiner shapes glyphs but is not a word boundary.
        $text = str_replace("\u{200C}", '', $text);

        // Unify letter variants.
        $text = strtr($text, self::URDU_LETTER_MAP);

        // Arabic-Indic and Extended Arabic-Indic digits -> ASCII, so "٥" and
        // "۵" and "5" are the same term.
        $digits = [];
        for ($i = 0; $i <= 9; $i++) {
            $digits[mb_chr(0x0660 + $i, 'UTF-8')] = (string) $i;
            $digits[mb_chr(0x06F0 + $i, 'UTF-8')] = (string) $i;
        }
        $text = strtr($text, $digits);

        return preg_replace('/\s+/u', ' ', $text) ?? $text;
    }

    public function isArabicScript(string $text): bool
    {
        return (bool) preg_match('/[' . self::ARABIC_SCRIPT . ']/u', $text);
    }

    /**
     * Label a chunk's dominant language, stored alongside it so retrieval can
     * report which language matched and so a future embedding model can be
     * chosen per chunk.
     */
    public function detectLanguage(string $text): string
    {
        $arabic = preg_match_all('/[' . self::ARABIC_SCRIPT . ']/u', $text);
        $latin  = preg_match_all('/[a-z]/i', $text);

        if ($arabic === 0) {
            return 'en';
        }
        if ($latin === 0) {
            return 'ur';
        }
        // Arabic script is denser per word than Latin, so require a clear
        // majority before calling a mixed chunk Urdu.
        return $arabic > $latin * 0.5 ? 'ur' : 'en';
    }

    /**
     * Normalised stop-word lookups, built once per process.
     *
     * The lists above are written in natural spelling, but tokens reaching
     * isStopword() have already been through normalize(). Those two forms are
     * not the same string: "میں" contains Noon Ghunna (U+06BA), which
     * normalisation folds to plain Noon, yielding "مین". Comparing a
     * normalised token against a raw list therefore silently fails to filter
     * the single most common word in Urdu. Normalising the lists the same way
     * keeps both sides in the same space.
     *
     * @var array<string, bool>|null
     */
    private static ?array $urduStopSet = null;

    /** @var array<string, bool>|null */
    private static ?array $englishStopSet = null;

    private function isStopword(string $token, bool $isUrdu): bool
    {
        if ($isUrdu) {
            self::$urduStopSet ??= $this->buildStopSet(self::URDU_STOPWORDS);
            return isset(self::$urduStopSet[$token]);
        }

        self::$englishStopSet ??= $this->buildStopSet(self::ENGLISH_STOPWORDS);
        return isset(self::$englishStopSet[$token]);
    }

    /**
     * @param array<int, string> $words
     * @return array<string, bool>
     */
    private function buildStopSet(array $words): array
    {
        $set = [];
        foreach ($words as $word) {
            $set[$this->normalize($word)] = true;
        }
        return $set;
    }

    /**
     * Lightweight English suffix stripping.
     *
     * Deliberately not full Porter: aggressive stemming mangles the technical
     * vocabulary this corpus is full of ("processing" -> "process" is fine,
     * but Porter turns "algorithms" and "algorithmic" into different stems in
     * some implementations). This handles the common inflections and stops.
     */
    private function stemEnglish(string $token): string
    {
        $len = strlen($token);
        if ($len <= 3) {
            return $token;
        }

        foreach (['ational' => 'ate', 'iveness' => 'ive', 'fulness' => 'ful'] as $suffix => $replacement) {
            if (str_ends_with($token, $suffix) && $len - strlen($suffix) >= 3) {
                return substr($token, 0, -strlen($suffix)) . $replacement;
            }
        }

        if (str_ends_with($token, 'ies') && $len > 4) {
            return substr($token, 0, -3) . 'y';
        }
        if (str_ends_with($token, 'sses')) {
            return substr($token, 0, -2);
        }
        if (str_ends_with($token, 'ing') && $len > 5) {
            return $this->restoreVowel(substr($token, 0, -3));
        }
        if (str_ends_with($token, 'ed') && $len > 4) {
            return $this->restoreVowel(substr($token, 0, -2));
        }
        if (str_ends_with($token, 'ly') && $len > 4) {
            return substr($token, 0, -2);
        }
        // Plural "s", but not "ss" (class) or "us" (radius).
        if (str_ends_with($token, 's') && !str_ends_with($token, 'ss') && !str_ends_with($token, 'us') && $len > 3) {
            return substr($token, 0, -1);
        }

        return $token;
    }

    /**
     * Undo consonant doubling and restore a dropped "e" so that inflected and
     * base forms land on the same stem: "running" -> "run", "coding" -> "code".
     */
    private function restoreVowel(string $stem): string
    {
        $len = strlen($stem);
        if ($len >= 2 && $stem[$len - 1] === $stem[$len - 2] && !in_array($stem[$len - 1], ['s', 'l', 'z'], true)) {
            return substr($stem, 0, -1);
        }
        // A stem with no vowel in its tail is usually missing a silent "e".
        if ($len >= 3 && !preg_match('/[aeiou]/', substr($stem, -2))) {
            return $stem . 'e';
        }
        return $stem;
    }
}
