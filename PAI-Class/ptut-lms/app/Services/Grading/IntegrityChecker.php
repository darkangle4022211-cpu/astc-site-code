<?php

declare(strict_types=1);

namespace App\Services\Grading;

use App\Core\Database;

/**
 * Academic-integrity signals for submitted work.
 *
 * Two signals, with deliberately different confidence levels:
 *
 * 1. **Student-to-student similarity** — reliable and defensible. Compares a
 *    submission against every other submission for the same assignment using
 *    shingled fingerprints. When two students share long word sequences,
 *    that is evidence, and the overlapping passage can be shown to prove it.
 *
 * 2. **AI-generated-text likelihood** — deliberately weak and labelled as
 *    such. Public detectors have high false-positive rates and they misfire
 *    hardest on non-native English writers, which describes most of this
 *    university's students. Accusing a student of cheating because their
 *    prose is unusually regular is a serious harm, and the tooling is not
 *    good enough to support it.
 *
 * So this class NEVER produces a verdict, only a signal for a human. Nothing
 * here auto-penalises, and the AI signal is returned with an explicit caveat
 * that the UI is expected to display.
 */
final class IntegrityChecker
{
    /** Words per shingle. Long enough to be meaningful, short enough to catch paraphrase-by-reordering. */
    private const SHINGLE_SIZE = 5;

    /** Similarity below this is normal overlap (shared terminology, quoted question text). */
    private const REPORT_THRESHOLD = 0.15;

    /**
     * Compare one submission against its peers.
     *
     * @return array{
     *     checked: int,
     *     matches: array<int, array{studentId: string, studentName: string, similarity: float, sample: string}>,
     *     topSimilarity: float
     * }
     */
    public function compareWithPeers(string $assignmentId, string $submissionId, string $text): array
    {
        $text = trim($text);
        if (mb_strlen($text) < 120) {
            // Too short to say anything meaningful: two correct one-line
            // answers will always look identical.
            return ['checked' => 0, 'matches' => [], 'topSimilarity' => 0.0];
        }

        $mine = $this->shingles($text);
        if ($mine === []) {
            return ['checked' => 0, 'matches' => [], 'topSimilarity' => 0.0];
        }

        $db = Database::instance();
        $peers = $db->find('submissions', [
            'assignmentId' => $assignmentId,
            '_id'          => ['$ne' => $submissionId],
        ]);

        $matches = [];
        $checked = 0;

        foreach ($peers as $peer) {
            $peerText = trim((string) ($peer['text'] ?? ''));
            if (mb_strlen($peerText) < 120) {
                continue;
            }
            $checked++;

            $theirs = $this->shingles($peerText);
            if ($theirs === []) {
                continue;
            }

            $similarity = $this->jaccard($mine, $theirs);
            if ($similarity < self::REPORT_THRESHOLD) {
                continue;
            }

            $student = \App\Models\User::findById((string) ($peer['studentId'] ?? ''));

            $matches[] = [
                'studentId'   => (string) ($peer['studentId'] ?? ''),
                'studentName' => $student['profile']['fullName'] ?? 'Unknown student',
                'similarity'  => round($similarity * 100, 1),
                // The longest shared run, so a teacher can see the actual
                // evidence rather than trusting a percentage.
                'sample'      => $this->longestSharedRun($text, $peerText),
            ];
        }

        usort($matches, static fn(array $a, array $b): int => $b['similarity'] <=> $a['similarity']);
        $matches = array_slice($matches, 0, 5);

        return [
            'checked'       => $checked,
            'matches'       => $matches,
            'topSimilarity' => $matches[0]['similarity'] ?? 0.0,
        ];
    }

    /**
     * Heuristic signal for machine-generated prose.
     *
     * Uses surface regularity — burstiness of sentence length, vocabulary
     * repetition, and the density of connective phrasing that instruction-tuned
     * models overuse. This is NOT a detector. It is a weak prior, returned
     * with the caveat string the UI must show alongside it.
     *
     * @return array{score: int, band: string, signals: array<int, string>, caveat: string}
     */
    public function aiTextSignal(string $text): array
    {
        $text = trim($text);
        $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $sentences = array_values(array_filter(
            array_map('trim', preg_split('/(?<=[.!?۔])\s+/u', $text) ?: []),
            static fn(string $s): bool => $s !== '',
        ));

        if (count($words) < 80 || count($sentences) < 4) {
            return [
                'score'   => 0,
                'band'    => 'insufficient',
                'signals' => [],
                'caveat'  => 'Too short to assess.',
            ];
        }

        $signals = [];
        $score = 0;

        // 1. Burstiness. Human writing varies sentence length far more than
        //    generated text does.
        $lengths = array_map(static fn(string $s): int => count(preg_split('/\s+/u', $s, -1, PREG_SPLIT_NO_EMPTY) ?: []), $sentences);
        $mean = array_sum($lengths) / count($lengths);
        $variance = array_sum(array_map(static fn(int $l): float => ($l - $mean) ** 2, $lengths)) / count($lengths);
        $cv = $mean > 0 ? sqrt($variance) / $mean : 0.0;

        if ($cv < 0.35) {
            $score += 30;
            $signals[] = 'Sentence lengths are unusually uniform (low burstiness).';
        }

        // 2. Lexical diversity. Generated prose tends to reuse a narrower set
        //    of words at a given length.
        $lower = array_map(static fn(string $w): string => mb_strtolower(trim($w, ".,;:!?()\"'")), $words);
        $ttr = count(array_unique($lower)) / count($lower);
        if ($ttr < 0.42) {
            $score += 20;
            $signals[] = 'Vocabulary is repetitive for the length of the text.';
        }

        // 3. Connective scaffolding that instruction-tuned models overuse.
        $markers = ['furthermore', 'moreover', 'in conclusion', 'it is important to note',
                    'overall', 'additionally', 'in summary', 'delve', 'crucial role',
                    'it is worth noting', 'firstly', 'secondly'];
        $hits = 0;
        $haystack = mb_strtolower($text);
        foreach ($markers as $m) {
            $hits += substr_count($haystack, $m);
        }
        $per100 = ($hits / max(1, count($words))) * 100;
        if ($per100 > 0.8) {
            $score += 25;
            $signals[] = "Heavy use of formulaic connectives ({$hits} occurrences).";
        }

        // 4. Near-total absence of contractions and first person, in a piece
        //    long enough that you would expect some.
        if (count($words) > 200
            && !preg_match("/\b(i|we|my|our)\b/i", $text)
            && !preg_match("/\w'(s|t|re|ve|ll|d)\b/i", $text)) {
            $score += 15;
            $signals[] = 'No first person or contractions across a long passage.';
        }

        $score = min(100, $score);
        $band = match (true) {
            $score >= 65 => 'elevated',
            $score >= 40 => 'moderate',
            default      => 'low',
        };

        return [
            'score'   => $score,
            'band'    => $band,
            'signals' => $signals,
            'caveat'  => 'This is a weak statistical signal, not evidence. These measures '
                . 'misfire frequently on careful, formal writing and on students writing in a '
                . 'second language. Never use it alone as grounds for an academic-integrity '
                . 'case — read the work and talk to the student.',
        ];
    }

    /* ------------------------------------------------------------------ */

    /**
     * Overlapping word n-grams, hashed.
     *
     * Shingling catches copied passages that have been lightly edited, which
     * comparing whole documents or single words both miss.
     *
     * @return array<string, true>
     */
    private function shingles(string $text): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($words) < self::SHINGLE_SIZE) {
            return [];
        }

        $out = [];
        $limit = count($words) - self::SHINGLE_SIZE;
        for ($i = 0; $i <= $limit; $i++) {
            $gram = implode(' ', array_slice($words, $i, self::SHINGLE_SIZE));
            $out[md5($gram)] = true;
        }
        return $out;
    }

    /**
     * @param array<string, true> $a
     * @param array<string, true> $b
     */
    private function jaccard(array $a, array $b): float
    {
        $intersection = count(array_intersect_key($a, $b));
        if ($intersection === 0) {
            return 0.0;
        }
        $union = count($a) + count($b) - $intersection;
        return $union > 0 ? $intersection / $union : 0.0;
    }

    /**
     * Longest run of consecutive shared words, as displayable evidence.
     */
    private function longestSharedRun(string $a, string $b): string
    {
        $wa = preg_split('/\s+/u', trim($a), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $wbLower = mb_strtolower(' ' . implode(' ', preg_split('/\s+/u', trim($b), -1, PREG_SPLIT_NO_EMPTY) ?: []) . ' ');

        $best = '';
        $count = count($wa);

        for ($i = 0; $i < $count; $i++) {
            $run = [];
            for ($j = $i; $j < $count; $j++) {
                $run[] = $wa[$j];
                if (count($run) < self::SHINGLE_SIZE) {
                    continue;
                }
                $candidate = implode(' ', $run);
                if (!str_contains($wbLower, ' ' . mb_strtolower($candidate) . ' ')) {
                    break;
                }
                if (mb_strlen($candidate) > mb_strlen($best)) {
                    $best = $candidate;
                }
            }
            // A long match has been found; scanning every remaining offset adds
            // cost without changing the teacher-facing result.
            if (mb_strlen($best) > 400) {
                break;
            }
        }

        return mb_strimwidth($best, 0, 400, '…');
    }
}
