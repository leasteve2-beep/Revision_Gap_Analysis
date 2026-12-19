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
 * Knowledge gaps quiz report: how many questions each student answered correctly,
 * partially correctly, incorrectly or not at all, for this quiz.
 *
 * @package   quiz_gaps
 * @copyright 2026 Revize 365
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use mod_quiz\local\reports\report_base;
use quiz_gaps\bands;
use quiz_gaps\breakdown;
use quiz_gaps\charts;
use quiz_gaps\gaps_table;

/**
 * The report class, loaded by mod/quiz/report.php.
 */
class quiz_gaps_report extends report_base {

    /** @var context_module The quiz context. */
    protected $context;

    /**
     * Display the report.
     *
     * @param stdClass $quiz This quiz.
     * @param stdClass $cm The course-module for this quiz.
     * @param stdClass $course The course we are in.
     */
    public function display($quiz, $cm, $course) {
        global $OUTPUT, $PAGE;

        $this->context = context_module::instance($cm->id);
        require_capability('mod/quiz:viewreports', $this->context);

        $currentgroup = $this->get_selected_group($cm, $course);
        $selectorurl = new moodle_url('/mod/quiz/report.php', ['id' => $cm->id, 'mode' => 'gaps']);
        $baseurl = new moodle_url($selectorurl);
        if ($currentgroup > 0) {
            $baseurl->param('group', $currentgroup);
        }

        $hasquestions = quiz_has_questions($quiz->id);
        $canshow = $hasquestions && $currentgroup != self::NO_GROUPS_ALLOWED;

        $download = optional_param('download', '', PARAM_ALPHA);
        $table = new gaps_table('quiz-gaps-report', $quiz, $cm, $course, $this->context,
                max($currentgroup, 0), $baseurl, $download !== '' && $canshow);

        // Export: output the file only, with no page around it. This ends the request.
        if ($download && $canshow) {
            $filename = clean_filename(format_string($quiz->name, true) . '-' . get_string('gaps', 'quiz_gaps'));
            $table->is_downloading($download, $filename, get_string('gaps', 'quiz_gaps'));
            $table->out(0, false);
        }

        $this->print_header_and_tabs($cm, $course, $quiz, 'gaps');
        $this->print_group_selector($cm, $course, $selectorurl, $currentgroup);

        if (!$hasquestions) {
            echo quiz_no_questions_message($quiz, $cm, $this->context);
            return;
        }
        if ($currentgroup == self::NO_GROUPS_ALLOWED) {
            echo $OUTPUT->notification(get_string('notingroup'));
            return;
        }

        // Charts first: they cover every student in the selected group, whatever page or name filter the table is on.
        echo charts::render($table->get_all_rows(), $table->showpending);

        echo breakdown::render($table->get_breakdown_rows(), $table->showpending);

        $PAGE->requires->js_call_amd('quiz_gaps/attempts', 'init', [[
            'contextid' => $this->context->id,
            'loading' => get_string('attemptsloading', 'quiz_gaps'),
            'error' => get_string('attemptserror', 'quiz_gaps'),
        ]]);
        $table->out(50, true);

        echo $this->legend();
        $pending = $table->showpending ? get_string('footnote_pending', 'quiz_gaps') : '';
        echo html_writer::tag('p', get_string('footnote', 'quiz_gaps', $pending), ['class' => 'text-muted small mt-2']);
    }

    /**
     * Key to the competency bar colours.
     *
     * @return string HTML.
     */
    protected function legend(): string {
        $items = '';
        foreach (bands::get_legend() as $item) {
            $items .= html_writer::tag('span',
                html_writer::span('', 'gaps-swatch', ['style' => 'background-color: ' . $item['color'] . ';']) .
                s($item['label']), ['class' => 'gaps-legend-item mr-3 me-3']);
        }
        return html_writer::div(html_writer::span(get_string('legendheading', 'quiz_gaps'), 'font-weight-bold fw-bold mr-2 me-2') .
            $items, 'gaps-legend mt-3');
    }

    /**
     * Work out which group is selected. Follows the quiz's own group mode when it has one,
     * otherwise any course group can be chosen.
     *
     * @param stdClass $cm Course module.
     * @param stdClass $course Course.
     * @return int Group id, 0 for everyone, or NO_GROUPS_ALLOWED.
     */
    protected function get_selected_group($cm, $course): int {
        if (groups_get_activity_groupmode($cm, $course)) {
            return (int) $this->get_current_group($cm, $course, $this->context);
        }
        $groupid = optional_param('group', 0, PARAM_INT);
        if ($groupid) {
            $group = groups_get_group($groupid, 'id, courseid');
            if ($group && $group->courseid == $course->id) {
                return (int) $groupid;
            }
        }
        return 0;
    }

    /**
     * Print the group selector.
     *
     * @param stdClass $cm Course module.
     * @param stdClass $course Course.
     * @param moodle_url $url Page URL without a group parameter.
     * @param int $currentgroup Selected group.
     */
    protected function print_group_selector($cm, $course, moodle_url $url, int $currentgroup): void {
        global $OUTPUT;

        if (groups_get_activity_groupmode($cm, $course)) {
            groups_print_activity_menu($cm, $url);
            return;
        }
        $groups = groups_get_all_groups($course->id, 0, $cm->groupingid);
        if (!$groups) {
            return;
        }
        $options = [];
        foreach ($groups as $group) {
            $options[$group->id] = format_string($group->name, true, ['context' => context_course::instance($course->id)]);
        }
        $select = new single_select($url, 'group', $options, max($currentgroup, 0),
                [0 => get_string('allparticipants')], 'gapsgroupform');
        $select->set_label(get_string('group'));
        echo html_writer::div($OUTPUT->render($select), 'mb-3');
    }
}
