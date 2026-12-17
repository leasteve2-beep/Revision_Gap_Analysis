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
 * The attempt break-out: one row per submitted attempt of one student, latest first.
 *
 * @package   quiz_gaps
 * @copyright 2026 Revize 365
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quiz_gaps;

defined('MOODLE_INTERNAL') || die();

/**
 * Loads and renders the submitted attempts of a single student for the break-out under their row.
 */
class attempts {
    /** @var int Most attempts shown. Paging through more is a later decision. */
    const LIMIT = 10;

    /**
     * SQL for the attempts of one student in one quiz. Pure string building so it can be tested without Moodle.
     *
     * @return string Needs parameters :gapsquiz, :gapsuser and :gapsfinished.
     */
    public static function get_sql(): string {
        $count = function (array $states, string $alias): string {
            return "SUM(CASE WHEN qas.state IN ('" . implode("', '", $states) . "') THEN 1 ELSE 0 END) AS $alias";
        };
        return "SELECT qa.id, qa.attempt, qa.timefinish,
                       " . $count(gaps_table::STATES_CORRECT, 'numcorrect') . ",
                       " . $count(gaps_table::STATES_PARTIAL, 'numpartial') . ",
                       " . $count(gaps_table::STATES_INCORRECT, 'numincorrect') . ",
                       " . $count(gaps_table::STATES_PENDING, 'numpending') . ",
                       " . $count(gaps_table::STATES_NOTANSWERED, 'numnotanswered') . "
                  FROM {quiz_attempts} qa
             LEFT JOIN {question_attempts} qna ON qna.questionusageid = qa.uniqueid
             LEFT JOIN {question_attempt_steps} qas ON qas.questionattemptid = qna.id
                   AND qas.sequencenumber = (SELECT MAX(qas2.sequencenumber)
                                               FROM {question_attempt_steps} qas2
                                              WHERE qas2.questionattemptid = qna.id)
                 WHERE qa.quiz = :gapsquiz AND qa.userid = :gapsuser AND qa.state = :gapsfinished AND qa.preview = 0
              GROUP BY qa.id, qa.attempt, qa.timefinish
              ORDER BY qa.timefinish DESC, qa.id DESC";
    }

    /**
     * The latest submitted attempts of a student, newest first.
     *
     * @param int $quizid Quiz id.
     * @param int $userid User id.
     * @return array [\stdClass[] rows, int total number of submitted attempts]
     */
    public static function load(int $quizid, int $userid): array {
        global $DB;
        $params = ['gapsquiz' => $quizid, 'gapsuser' => $userid, 'gapsfinished' => \mod_quiz\quiz_attempt::FINISHED];
        $rows = $DB->get_records_sql(self::get_sql(), $params, 0, self::LIMIT);
        $total = $DB->count_records('quiz_attempts',
            ['quiz' => $quizid, 'userid' => $userid, 'state' => \mod_quiz\quiz_attempt::FINISHED, 'preview' => 0]);
        return [array_values($rows), $total];
    }

    /**
     * Whether the current user may see this student's attempts: the same rule as the main report, which in separate
     * groups mode limits teachers to the students in their own groups.
     *
     * @param \stdClass|\cm_info $cm Course module.
     * @param \context_module $context Quiz context.
     * @param int $userid Student.
     * @return bool
     */
    public static function can_view_user($cm, \context_module $context, int $userid): bool {
        if (groups_get_activity_groupmode($cm) != SEPARATEGROUPS || has_capability('moodle/site:accessallgroups', $context)) {
            return true;
        }
        foreach (groups_get_activity_allowed_groups($cm) as $group) {
            if (groups_is_member($group->id, $userid)) {
                return true;
            }
        }
        return false;
    }

    /**
     * The break-out table.
     *
     * @param \stdClass[] $rows Rows from load(), newest first.
     * @param int $total Number of submitted attempts the student has.
     * @param string $name The student's full name (already safe to print).
     * @return string HTML.
     */
    public static function render(array $rows, int $total, string $name): string {
        if (!$rows) {
            return \html_writer::tag('p', s(get_string('noattemptsfound', 'quiz_gaps')), ['class' => 'text-muted mb-0']);
        }
        $showpending = false;
        foreach ($rows as $row) {
            if ((int) $row->numpending > 0) {
                $showpending = true;
            }
        }

        $right = 'text-right text-end';
        $head = '';
        $columns = [
            ['attemptno', ''],
            ['submitted', ''],
            ['questionsanswered', $right],
            ['correct', "$right gaps-correct"],
            ['partiallycorrect', "$right gaps-partial"],
            ['incorrect', "$right gaps-incorrect"],
        ];
        if ($showpending) {
            $columns[] = ['awaitingmarking', "$right gaps-pending"];
        }
        $columns[] = ['notanswered', "$right gaps-notanswered"];
        $columns[] = ['competency', 'gaps-competency-col'];
        foreach ($columns as [$string, $class]) {
            $head .= \html_writer::tag('th', s(get_string($string, 'quiz_gaps')), ['scope' => 'col', 'class' => $class]);
        }

        $body = '';
        foreach ($rows as $row) {
            $correct = (int) $row->numcorrect;
            $partial = (int) $row->numpartial;
            $incorrect = (int) $row->numincorrect;
            $pending = (int) $row->numpending;
            $notanswered = (int) $row->numnotanswered;
            $pct = percentages::competency($correct, $partial, $incorrect, $pending, $notanswered);

            $cells = \html_writer::tag('td', (string) (int) $row->attempt) .
                \html_writer::tag('td', s(userdate($row->timefinish, get_string('strftimedatetimeshort', 'langconfig'))),
                    ['class' => 'text-nowrap']) .
                \html_writer::tag('td', (string) ($correct + $partial + $incorrect + $pending), ['class' => $right]) .
                \html_writer::tag('td', (string) $correct, ['class' => "$right gaps-correct"]) .
                \html_writer::tag('td', (string) $partial, ['class' => "$right gaps-partial"]) .
                \html_writer::tag('td', (string) $incorrect, ['class' => "$right gaps-incorrect"]);
            if ($showpending) {
                $cells .= \html_writer::tag('td', (string) $pending, ['class' => "$right gaps-pending"]);
            }
            $cells .= \html_writer::tag('td', (string) $notanswered, ['class' => "$right gaps-notanswered"]) .
                \html_writer::tag('td', competency::bar($pct), ['class' => 'gaps-competency-col']);
            $body .= \html_writer::tag('tr', $cells);
        }

        $out = \html_writer::tag('table',
            \html_writer::tag('caption', s(get_string('attemptsfor', 'quiz_gaps', $name)), ['class' => 'accesshide']) .
            \html_writer::tag('thead', \html_writer::tag('tr', $head)) .
            \html_writer::tag('tbody', $body),
            ['class' => 'table table-sm generaltable gaps-attempts-table mb-1']);
        if ($total > count($rows)) {
            $out .= \html_writer::tag('p',
                s(get_string('attemptslimit', 'quiz_gaps', (object) ['shown' => count($rows), 'total' => $total])),
                ['class' => 'text-muted small mb-0']);
        }
        return $out;
    }
}
