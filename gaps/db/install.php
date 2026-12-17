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
 * Registers the Knowledge gaps report with the quiz.
 *
 * @package   quiz_gaps
 * @copyright 2026 Revize 365
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Post-install script: add the report to the list of quiz reports.
 */
function xmldb_quiz_gaps_install() {
    global $DB;

    $record = new stdClass();
    $record->name         = 'gaps';
    $record->displayorder = 5000; // After the standard reports (grades, responses, statistics, manual grading).
    // No capability set, so mod/quiz:viewreports is used.

    $DB->insert_record('quiz_reports', $record);
}
