<?php
// SPDX-License-Identifier: GPL-3.0-or-later
use local_progresslens\panel;
use local_progresslens\domain\progress;

require __DIR__ . '/../moodle/local/progresslens/classes/domain/progress.php';
require __DIR__ . '/../moodle/local/progresslens/classes/panel.php';
$t = fn($key) => $key;
foreach ([1, 4, 5, 6, 100] as $width) {
    $labels = array_map(fn($n) => "Atividade $n", range(1, $width));
    $marks = array_fill(0, $width, true);
    $marks[$width - 1] = false;
    $rows = [];
    foreach ([false, true] as $official) {
        $row = progress::assess($official, $marks);
        $row['open'] = array_map(fn($key) => $labels[$key], $row['open']);
        $rows[] = ['name' => 'Teste', 'labels' => $labels, 'marks' => $marks] + $row;
    }
    $data = panel::data($rows, '', $t, 'Curso', false);
    if ($data['matrix'] !== ($width <= 5) || $data['pending'] !== 1 || $data['rate'] != 50 ||
            count($data['rows'][0]['cells']) !== $width || $data['rows'][1]['hasopen'] ||
            $data['rows'][1]['cells'][$width - 1]['met'] || $data['export'] ||
            !str_contains($data['rows'][0]['action'], "Atividade $width")) {
        throw new RuntimeException("Falha com $width critérios");
    }
}
if (panel::data([], 'empty', $t, 'Curso', true)['export']) {
    throw new RuntimeException('Lista vazia');
}
echo "Painel aprovado para 1, 4, 5, 6 e 100 critérios e lista vazia.\n";
