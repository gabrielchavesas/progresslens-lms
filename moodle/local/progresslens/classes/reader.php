<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace local_progresslens;

use local_progresslens\domain\progress;

/** Reads a bounded course snapshot. No user or group IDs come from the browser. */
final class reader {
    public static function read(\stdClass $course, \context_course $context): array {
        global $DB, $USER;
        $info = new \completion_info($course);
        if (!$info->is_enabled() || !($criteria = $info->get_criteria())) {
            return [[], 'unconfigured'];
        }
        $groups = 0;
        if (groups_get_course_groupmode($course) == SEPARATEGROUPS &&
                !has_capability('moodle/site:accessallgroups', $context)) {
            $groups = array_keys(groups_get_all_groups($course->id, $USER->id, 0, 'g.id'));
            if (!$groups) {
                return [[], 'empty'];
            }
        }
        $fields = 'u.id,u.suspended,u.' . implode(',u.', \core_user\fields::get_name_fields());
        $users = get_enrolled_users($context, 'moodle/course:isincompletionreports', $groups,
            $fields, 'u.firstname,u.lastname,u.id', 0, 501, true);
        if (count($users) > 500 || count($criteria) > 100) {
            return [[], 'limit'];
        }
        $users = array_filter($users, fn($user) => !$user->suspended);
        if (!$users) {
            return [[], 'empty'];
        }
        $labels = [];
        $modules = get_fast_modinfo($course)->get_cms();
        foreach ($criteria as $criterion) {
            $label = $criterion->get_type_title();
            if ($criterion->criteriatype == COMPLETION_CRITERIA_TYPE_ACTIVITY) {
                $cm = $modules[$criterion->moduleinstance] ?? null;
                if ($cm && $cm->uservisible) {
                    $label = $cm->name;
                }
            }
            $labels[$criterion->id] = $label;
        }
        [$in, $params] = $DB->get_in_or_equal(array_keys($users));
        $params[] = $course->id;
        $official = $DB->get_fieldset_sql("SELECT userid FROM {course_completions}
            WHERE userid $in AND course = ? AND timecompleted > 0", $params);
        $passed = [];
        $records = $DB->get_recordset_sql("SELECT userid, criteriaid FROM {course_completion_crit_compl}
            WHERE userid $in AND course = ? AND timecompleted > 0", $params);
        foreach ($records as $record) {
            $passed[$record->userid][$record->criteriaid] = true;
        }
        $records->close();
        $rows = [];
        foreach ($users as $user) {
            $states = [];
            foreach ($labels as $key => $label) {
                $states[$key] = isset($passed[$user->id][$key]);
            }
            $result = progress::assess(in_array($user->id, $official), $states);
            $result['marks'] = array_values($states);
            $result['labels'] = array_values($labels);
            $result['open'] = array_map(fn($key) => $labels[$key], $result['open']);
            $rows[] = ['name' => fullname($user)] + $result;
        }
        return [$rows, ''];
    }
}
