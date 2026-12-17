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
 * The coloured competency bar, shared by the main table and the attempt break-out table.
 *
 * @package   quiz_gaps
 * @copyright 2026 Revize 365
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quiz_gaps;

defined('MOODLE_INTERNAL') || die();

/**
 * Renders a competency percentage as a horizontal coloured bar with the value beside it.
 */
class competency {
    /**
     * Competency bar.
     *
     * @param int|null $pct Whole-number percentage, or null when there were no questions.
     * @return string HTML.
     */
    public static function bar(?int $pct): string {
        if ($pct === null) {
            return \html_writer::div(
                \html_writer::div('', 'progress gaps-progress', ['aria-hidden' => 'true']) .
                \html_writer::span('–', 'gaps-value text-muted', ['title' => get_string('nocompetency', 'quiz_gaps')]),
                'gaps-competency');
        }
        $bar = \html_writer::div('', 'progress-bar', [
            'role' => 'progressbar',
            'style' => 'width: ' . $pct . '%; background-color: ' . bands::color_for($pct) . ';',
            'aria-valuenow' => $pct,
            'aria-valuemin' => 0,
            'aria-valuemax' => 100,
            'aria-label' => get_string('competency', 'quiz_gaps') . ' ' . $pct . '%',
        ]);
        return \html_writer::div(
            \html_writer::div($bar, 'progress gaps-progress') . \html_writer::span($pct . '%', 'gaps-value'),
            'gaps-competency');
    }
}
