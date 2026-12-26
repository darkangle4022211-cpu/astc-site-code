<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Core\Logger;

/**
 * AI Content Detection & Stylometric Analysis Pipeline.
 * Evaluates document text and OCR content for AI/LLM fingerprints.
 */
class AIDetector
{
    /**
     * Detect if text is AI-generated.
     * Returns:
     * [
     *    'isAiGenerated' => bool,
     *    'aiScore'       => float (0 to 100),
     *    'confidence'    => string ('high'|'medium'|'low'),
     *    'reasons'       => array<string>,
     *    'label'         => string ('🚨 Flagged AI-Generated'|'⚠️ Likely AI-Assisted'|'✅ Human Written'),
     * ]
     */
    public static function analyze(string $text): array
    {
        $text = trim($text);
        if (strlen($text) < 50) {
            return [
                'isAiGenerated' => false,
                'aiScore' => 0.0,
                'confidence' => 'low',
                'reasons' => ['Text length too short for reliable AI detection analysis.'],
                'label' => '✅ Human Written',
            ];
        }

        // 1. Statistical Stylometric & Pattern Analysis
        $statisticalResult = self::statisticalAnalysis($text);

        // 2. Mistral AI Stylometric & Linguistic Analysis
        $aiResult = null;
        if (AI::chatAvailable()) {
            try {
                $systemPrompt = "You are a forensic AI content detector. Analyze the student text for indicators of AI LLM generation (e.g. ChatGPT, Claude, Gemini, Mistral). Assess sentence structure uniformity, vocabulary entropy, characteristic transitional tropes, and predictability.";

                $userPrompt = "Student Submitted Text:\n" . substr($text, 0, 4000) . "\n\n"
                    . "Analyze the text objectively for AI generation features. Return ONLY a JSON object formatted exactly as:\n"
                    . "{\n"
                    . "  \"aiScore\": <integer between 0 and 100 representing probability of AI generation>,\n"
                    . "  \"isAiGenerated\": <boolean, true if aiScore >= 65>,\n"
                    . "  \"confidence\": \"<high|medium|low>\",\n"
                    . "  \"reasons\": [\"<specific stylistic observation 1>\", \"<specific stylistic observation 2>\"]\n"
                    . "}";

                $reply = AI::chat()->chat([
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ], ['temperature' => 0.0, 'maxTokens' => 300]);

                $clean = preg_replace('/```json\s*|\s*```/', '', trim($reply));
                $decoded = json_decode($clean, true);

                if (is_array($decoded) && isset($decoded['aiScore'])) {
                    $score = (float) $decoded['aiScore'];
                    $reasons = is_array($decoded['reasons'] ?? null) ? $decoded['reasons'] : [];
                    $aiResult = [
                        'aiScore' => round(max(0.0, min(100.0, $score)), 1),
                        'isAiGenerated' => $score >= 65.0,
                        'confidence' => (string) ($decoded['confidence'] ?? 'medium'),
                        'reasons' => $reasons,
                    ];
                }
            } catch (\Throwable $e) {
                Logger::error('AIDetector LLM analysis failed', ['error' => $e->getMessage()]);
            }
        }

        // Combine statistical & model results
        if ($aiResult !== null) {
            $finalScore = $aiResult['aiScore'];
            $reasons = array_values(array_unique(array_merge($aiResult['reasons'], $statisticalResult['reasons'])));
            $isAi = $finalScore >= 65.0;
        } else {
            $finalScore = $statisticalResult['aiScore'];
            $reasons = $statisticalResult['reasons'];
            $isAi = $statisticalResult['isAiGenerated'];
        }

        $label = $finalScore >= 65.0 ? '🚨 Flagged AI-Generated' : ($finalScore >= 45.0 ? '⚠️ Likely AI-Assisted' : '✅ Human Written');

        return [
            'isAiGenerated' => $isAi,
            'aiScore' => round($finalScore, 1),
            'confidence' => $aiResult['confidence'] ?? 'medium',
            'reasons' => $reasons,
            'label' => $label,
        ];
    }

    private static function statisticalAnalysis(string $text): array
    {
        $reasons = [];
        $score = 15.0; // Baseline

        // Check common LLM signature phrases
        $llmPhrases = [
            'furthermore', 'in conclusion', 'it is important to note', 'it is worth noting',
            'delve into', 'tapestry', 'testament to', 'in summary', 'pivotal role',
            'seamlessly', 'multifaceted', 'beacon of', 'landscape of', 'underscores the'
        ];

        $lower = strtolower($text);
        $foundPhrases = [];
        foreach ($llmPhrases as $phrase) {
            if (str_contains($lower, $phrase)) {
                $foundPhrases[] = '"' . $phrase . '"';
            }
        }

        if (count($foundPhrases) >= 3) {
            $score += min(45.0, count($foundPhrases) * 10.0);
            $reasons[] = 'Contains multiple signature LLM transition phrases: ' . implode(', ', array_slice($foundPhrases, 0, 4));
        }

        // Sentence length variance check (burstiness)
        $sentences = preg_split('/[.!?]+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        if (count($sentences) > 4) {
            $lengths = array_map(fn($s) => str_word_count(trim($s)), $sentences);
            $avg = array_sum($lengths) / max(1, count($lengths));
            $variance = 0.0;
            foreach ($lengths as $l) {
                $variance += pow($l - $avg, 2);
            }
            $variance /= max(1, count($lengths));
            $stdDev = sqrt($variance);

            if ($stdDev < 3.5 && $avg > 8.0) {
                $score += 25.0;
                $reasons[] = 'Unusually low sentence length variance (hyper-uniform syntax structure typical of LLMs).';
            }
        }

        return [
            'aiScore' => min(95.0, $score),
            'isAiGenerated' => $score >= 65.0,
            'reasons' => $reasons,
        ];
    }
}
