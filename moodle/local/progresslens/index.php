<?php
// SPDX-License-Identifier: GPL-3.0-or-later
use local_progresslens\domain\progress;
use local_progresslens\reader;
use local_progresslens\panel;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/completionlib.php');

$id = required_param('id', PARAM_INT);
$course = get_course($id);
require_login($course, false);
$context = context_course::instance($id);
require_capability('local/progresslens:view', $context);
require_capability('report/completion:view', $context);
$component = 'local_progresslens';
if ($id == SITEID || isguestuser()) {
    throw new moodle_exception('invalid', $component);
}
$PAGE->set_url('/local/progresslens/index.php', ['id' => $id]);
$PAGE->set_context($context);
$PAGE->set_pagelayout('report');
$PAGE->set_cacheable(false);
$export = optional_param('export', false, PARAM_BOOL);
if ($export) {
    require_capability('local/progresslens:export', $context);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['sesskey'])) {
        throw new moodle_exception('invalid', $component);
    }
    require_sesskey();
}
[$rows, $message] = reader::read($course, $context);
$t = fn($key) => get_string($key, $component);
if ($export) {
    $status = required_param('status', PARAM_RAW);
    $query = trim(required_param('q', PARAM_RAW));
    if ($message || !in_array($status, ['all', 'pending', 'complete', 'partial', 'none', 'review'], true)
            || core_text::strlen($query) > 100) {
        throw new moodle_exception('invalid', $component);
    }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="progresslens.csv"');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    $out = fopen('php://output', 'wb');
    fwrite($out, "\xEF\xBB\xBF");
    $write = fn($values) => fputcsv($out, array_map([progress::class, 'cell'], $values), ';', '"', '');
    $write(array_map($t, ['student', 'status', 'criteria', 'action', 'open']));
    foreach ($rows as $row) {
        if (($status === 'all' || ($status === 'pending' && $row['state'] !== 'complete') || $row['state'] === $status) &&
                str_contains(core_text::strtolower($row['name']), core_text::strtolower($query))) {
            $write([$row['name'], $t($row['state']), $row['done'] . ' / ' . $row['total'],
                panel::action($row, $t), implode(' | ', $row['open'])]);
        }
    }
    fclose($out);
    exit;
}
$PAGE->set_title($t('pluginname'));
$PAGE->set_heading($course->fullname);
$PAGE->requires->css(new moodle_url('/local/progresslens/panel.css'));
$PAGE->requires->js_call_amd('local_progresslens/panel', 'init');
echo $OUTPUT->header();

$canexport = has_capability('local/progresslens:export', $context);
$data = panel::data($rows, $message, $t, $course->fullname, $canexport);
$data['id'] = $id;
$data['sesskey'] = sesskey();
echo $OUTPUT->render_from_template('local_progresslens/panel', $data);
echo html_writer::link(new moodle_url('/report/completion/index.php', ['course' => $id]), $t('report'));
echo $OUTPUT->footer();
