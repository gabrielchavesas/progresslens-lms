<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace local_progresslens\domain;

/** The LMS owns the final decision, including alternative criteria and overrides. */
final class progress {
    public static function assess(bool $official, array $criteria): array {
        $done = array_keys(array_filter($criteria));
        $open = $official ? [] : array_keys(array_filter($criteria, fn($value) => !$value));
        $state = match (true) {
            $official => 'complete',
            !$criteria => 'unconfigured',
            !$open => 'review',
            !$done => 'none',
            default => 'partial',
        };
        return ['state' => $state, 'done' => count($done), 'total' => count($criteria), 'open' => $open];
    }

    public static function cell(string $value): string {
        $value = preg_replace('/[\p{Cc}\p{Cf}]+/u', ' ', $value);
        return preg_match('/^[\s\p{Z}]*[=+@\-＝＋＠－]/u', $value) ? "'" . $value : $value;
    }
}
