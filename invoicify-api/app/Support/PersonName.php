<?php

namespace App\Support;

/**
 * Helpers for the client name, which is stored as first / middle / last name
 * plus a combined display name ("First Middle Last") used by lists, search,
 * emails and reports.
 */
class PersonName
{
    /** "Maria", "Reyes", "Santos" -> "Maria Reyes Santos" (blank parts are skipped). */
    public static function compose(?string $first, ?string $middle, ?string $last): string
    {
        return collect([$first, $middle, $last])
            ->map(fn ($part) => trim((string) $part))
            ->filter()
            ->implode(' ');
    }

    /**
     * Best-effort split of a single full-name string, used for old records and for
     * imports that still have one "Name" column.
     * "Santos, Maria Reyes" and "Maria Reyes Santos" both give Maria / Reyes / Santos.
     *
     * @return array{first_name: ?string, middle_name: ?string, last_name: ?string}
     */
    public static function split(?string $full): array
    {
        $full = trim((string) preg_replace('/\s+/', ' ', (string) $full));

        if ($full === '') {
            return ['first_name' => null, 'middle_name' => null, 'last_name' => null];
        }

        if (str_contains($full, ',')) {
            [$last, $rest] = array_map('trim', explode(',', $full, 2));
            $words = $rest === '' ? [] : explode(' ', $rest);
            $first = array_shift($words);

            return [
                'first_name' => $first ?: null,
                'middle_name' => $words ? implode(' ', $words) : null,
                'last_name' => $last ?: null,
            ];
        }

        $words = explode(' ', $full);

        if (count($words) === 1) {
            return ['first_name' => $words[0], 'middle_name' => null, 'last_name' => null];
        }

        $first = array_shift($words);
        $last = array_pop($words);

        return [
            'first_name' => $first,
            'middle_name' => $words ? implode(' ', $words) : null,
            'last_name' => $last,
        ];
    }
}
