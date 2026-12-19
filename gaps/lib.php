<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Library functions for the Knowledge gaps quiz report.
 *
 * @package   quiz_gaps
 * @copyright 2026 Revize 365
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Fragment loaded by the browser when a teacher opens a student's attempts (core/fragment, core_get_fragment).
 * Returns the HTML of the attempt break-out table.
 *
 * @param array $args Includes 'context' (the quiz context, already validated by core_get_fragment) and 'userid'.
 * @return string HTML.
 */
function quiz_gaps_output_fragment_attempts(array $args): string {
    global $DB;

    $context = $args['context'] ?? null;
    if (!$context instanceof context_module) {
        throw new moodle_exception('invalidcontext');
    }
    $cm = get_coursemodule_from_id('quiz', $context->instanceid, 0, false, MUST_EXIST);
    require_capability('mod/quiz:viewreports', $context);

    $userid = (int) ($args['userid'] ?? 0);
    if (!\quiz_gaps\attempts::can_view_user($cm, $context, $userid)) {
        throw new required_capability_exception($context, 'moodle/site:accessallgroups', 'nopermissions', '');
    }

    $fields = implode(', ', array_merge(['id'], \core_user\fields::get_name_fields()));
    $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], $fields, MUST_EXIST);

    [$rows, $total] = \quiz_gaps\attempts::load((int) $cm->instance, $userid);
    $stats = \quiz_gaps\pace::load_quiz_stats((int) $cm->instance);
    return \quiz_gaps\attempts::render($rows, $total, s(fullname($user)), $stats);
}
