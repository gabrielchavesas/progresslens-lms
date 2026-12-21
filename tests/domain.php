<?php
// SPDX-License-Identifier: GPL-3.0-or-later
use local_progresslens\domain\progress;

require __DIR__ . '/../moodle/local/progresslens/classes/domain/progress.php';
$count = 0;
function check($actual, $expected): void {
    global $count;
    $count++;
    if ($actual !== $expected) {
        throw new RuntimeException("Caso $count falhou");
    }
}
check(progress::assess(false, [])['state'], 'unconfigured');
check(progress::assess(false, [false, false])['state'], 'none');
check(progress::assess(false, [true, false])['state'], 'partial');
check(progress::assess(false, [true, true])['state'], 'review');
check(progress::assess(true, [false, true])['state'], 'complete');
check(progress::assess(true, [false, true])['open'], []);
check(progress::assess(false, [13 => false, 41 => true])['open'], [13]);
check(progress::assess(false, [false, true])['done'], 1);
check(progress::cell('João; "Silva"'), 'João; "Silva"');
foreach (['=1', ' +2', '-3', '@x', "\t=1", "\u{FEFF}=1", "\u{00A0}＝1", "\r\n-1"] as $input) {
    check(str_starts_with(progress::cell($input), "'"), true);
}
echo "$count verificações passaram.\n";
