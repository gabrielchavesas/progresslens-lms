<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace local_progresslens\privacy;

final class provider implements \core_privacy\local\metadata\null_provider {
    public static function get_reason(): string {
        return 'privacy:metadata';
    }
}
