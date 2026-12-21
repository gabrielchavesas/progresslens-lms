<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();

function local_progresslens_extend_navigation_course($navigation, $course, $context) {
    if ($course->id != SITEID && has_capability('local/progresslens:view', $context)
            && has_capability('report/completion:view', $context)) {
        $navigation->add(get_string('pluginname', 'local_progresslens'),
            new moodle_url('/local/progresslens/index.php', ['id' => $course->id]),
            navigation_node::TYPE_CUSTOM, null, 'local_progresslens');
    }
}
