<?php

namespace App\Support;

// Matches a typed name against a real one, forgiving Arabic spelling habits and small typos
class FuzzyName
{
    // 0 is an exact part of the name, higher is further from it, null is no match
    public static function score(string $typed, string $name): ?int
    {
        $typed = self::normalize($typed);
        $name = self::normalize($name);

        if ($typed === '' || str_contains($name, $typed)) {
            return 0;
        }

        $words = explode(' ', $name);
        $total = 1; // always behind an exact match

        foreach (explode(' ', $typed) as $word) {
            $letters = mb_str_split($word);
            $length = count($letters);
            // short words must be right, longer ones may have one or two mistakes
            $allowed = $length <= 2 ? 0 : ($length <= 5 ? 1 : 2);
            $best = null;

            foreach ($words as $candidate) {
                if (str_contains($candidate, $word)) {
                    $best = 0;
                    break;
                }

                $target = mb_str_split($candidate);

                // also against the start of the word, for a name still being typed
                foreach ([$target, array_slice($target, 0, $length)] as $option) {
                    $distance = self::distance($letters, $option);
                    $best = $best === null ? $distance : min($best, $distance);
                }
            }

            if ($best > $allowed) {
                return null;
            }

            $total += $best;
        }

        return $total;
    }

    // One spelling for the letters people mix up, without marks or the leading "ال"
    public static function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text);
        $text = strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ؤ' => 'و', 'ئ' => 'ي']);
        $text = preg_replace('/(^|\s)ال(?=\S{2})/u', '$1', $text);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    // Edits needed to turn one word into the other; two swapped letters count as one
    private static function distance(array $a, array $b): int
    {
        $rows = [range(0, count($b))];

        for ($i = 1; $i <= count($a); $i++) {
            $rows[$i] = [$i];

            for ($j = 1; $j <= count($b); $j++) {
                $cost = $a[$i - 1] === $b[$j - 1] ? 0 : 1;
                $rows[$i][$j] = min($rows[$i - 1][$j] + 1, $rows[$i][$j - 1] + 1, $rows[$i - 1][$j - 1] + $cost);

                if ($i > 1 && $j > 1 && $a[$i - 1] === $b[$j - 2] && $a[$i - 2] === $b[$j - 1]) {
                    $rows[$i][$j] = min($rows[$i][$j], $rows[$i - 2][$j - 2] + 1);
                }
            }
        }

        return $rows[count($a)][count($b)];
    }
}
