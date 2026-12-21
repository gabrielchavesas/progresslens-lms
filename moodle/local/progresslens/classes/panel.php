<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace local_progresslens;

/** Presentation model used by the real course and offline fixtures. */
final class panel {
    public static function data(array $rows, string $message, callable $t, string $course, bool $export): array {
        $counts = array_count_values(array_column($rows, 'state'));
        $total = count($rows);
        $completed = $counts['complete'] ?? 0;
        $states = [];
        foreach (['partial', 'none', 'review', 'complete'] as $key) {
            $states[] = ['key' => $key, 'label' => $t($key), 'count' => $counts[$key] ?? 0];
        }
        $labels = [];
        foreach (explode(' ', 'pluginname all students student search status criteria action open export hint noresult rate ' .
                'reset details notice next previous of finished pending show filtered met unmet summary') as $key) {
            $labels[$key] = $t($key);
        }
        $columns = $rows[0]['labels'] ?? [];
        $matrix = count($columns) > 0 && count($columns) <= 5;
        foreach ($rows as &$row) {
            $row['status'] = $t($row['state']);
            $row['action'] = self::action($row, $t);
            $row['hasopen'] = !empty($row['open']);
            $row['cells'] = [];
            foreach ($row['marks'] as $index => $met) {
                $row['cells'][] = ['label' => $columns[$index], 'met' => $met];
            }
            unset($row['marks'], $row['labels']);
        }
        unset($row);
        return ['matrix' => $matrix, 'columns' => $columns, 'width' => count($columns), 'l' => $labels, 'course' => $course, 'states' => $states, 'rows' => $rows,
            'total' => $total, 'completed' => $completed, 'pending' => $total - $completed,
            'rate' => round(100 * $completed / max(1, $total)), 'export' => $export && $total,
            'message' => $message ? $t($message) : ''];
    }

    public static function action(array $row, callable $t): string {
        if (in_array($row['state'], ['none', 'partial'], true) && !empty($row['open'])) {
            return $t($row['state'] === 'none' ? 'start' : 'check') . ' ' . $row['open'][0];
        }
        return $t('act' . $row['state']);
    }
}
