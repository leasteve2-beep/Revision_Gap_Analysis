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
        return "SELECT qa.id, qa.attempt, qa.timestart, qa.timefinish,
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
              GROUP BY qa.id, qa.attempt, qa.timestart, qa.timefinish
              ORDER BY qa.timefinish DESC, qa.id DESC";
    }

    /**
     * The latest submitted attempts of a student, newest first. One extra, older attempt is loaded (LIMIT + 1) so
     * that the last row shown can still be checked for a quick retry; render() does not show it.
     *
     * @param int $quizid Quiz id.
     * @param int $userid User id.
     * @return array [\stdClass[] rows, int total number of submitted attempts]
     */
    public static function load(int $quizid, int $userid): array {
        global $DB;
        $params = ['gapsquiz' => $quizid, 'gapsuser' => $userid, 'gapsfinished' => \mod_quiz\quiz_attempt::FINISHED];
        $rows = $DB->get_records_sql(self::get_sql(), $params, 0, self::LIMIT + 1);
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
     * @param array $stats Quiz-wide pace statistics from pace::load_quiz_stats().
     * @return string HTML.
     */
    public static function render(array $rows, int $total, string $name, array $stats): string {
        if (!$rows) {
            return \html_writer::tag('p', s(get_string('noattemptsfound', 'quiz_gaps')), ['class' => 'text-muted mb-0']);
        }
        // Newest first. The row after the last one shown is only there to judge the last row's retry flag.
        $shown = array_slice($rows, 0, self::LIMIT);
        $showpending = false;
        foreach ($shown as $row) {
            if ((int) $row->numpending > 0) {
                $showpending = true;
            }
        }

        $right = 'text-right text-end';
        $head = '';
        $columns = [
            ['attemptno', ''],
            ['submitted', ''],
            ['timetaken', ''],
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
        foreach ($shown as $index => $row) {
            $correct = (int) $row->numcorrect;
            $partial = (int) $row->numpartial;
            $incorrect = (int) $row->numincorrect;
            $pending = (int) $row->numpending;
            $notanswered = (int) $row->numnotanswered;
            $pct = percentages::competency($correct, $partial, $incorrect, $pending, $notanswered);

            $duration = max(0, (int) $row->timefinish - (int) $row->timestart);
            $baseline = pace::baseline((int) $stats['count'], $stats['median'], $correct + $partial + $incorrect + $pending + $notanswered);
            $flags = '';
            if (pace::is_rushed($duration, $baseline, $pct)) {
                $flags .= self::flag('gaps-rushed', '⚡', get_string('rushedtip', 'quiz_gaps', self::pace_numbers()));
            }
            $previous = $rows[$index + 1] ?? null;
            $previouspct = $previous ? percentages::competency((int) $previous->numcorrect, (int) $previous->numpartial,
                (int) $previous->numincorrect, (int) $previous->numpending, (int) $previous->numnotanswered) : null;
            if ($previous && pace::is_quick_retry((int) $previous->timefinish, $previouspct, (int) $row->timestart)) {
                $flags .= self::flag('gaps-retry', '↻', get_string('retrytip', 'quiz_gaps', self::pace_numbers()));
            }

            $cells = \html_writer::tag('td', (string) (int) $row->attempt) .
                \html_writer::tag('td', s(userdate($row->timefinish, get_string('strftimedatetimeshort', 'langconfig'))),
                    ['class' => 'text-nowrap']) .
                \html_writer::tag('td', s(pace::format_duration($duration)) . $flags, ['class' => 'text-nowrap gaps-timetaken']) .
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
        if ($total > count($shown)) {
            $out .= \html_writer::tag('p',
                s(get_string('attemptslimit', 'quiz_gaps', (object) ['shown' => count($shown), 'total' => $total])),
                ['class' => 'text-muted small mb-1']);
        }
        return $out . self::key($stats);
    }

    /**
     * Numbers used in the flag explanations.
     *
     * @return \stdClass
     */
    protected static function pace_numbers(): \stdClass {
        return (object) ['time' => (int) round(pace::RUSH_FRACTION * 100), 'percent' => pace::RUSH_BELOW_PERCENT,
            'seconds' => pace::RETRY_SECONDS];
    }

    /**
     * A small flag symbol with its explanation as a tooltip and for screen readers.
     *
     * @param string $class CSS class.
     * @param string $symbol Visible symbol.
     * @param string $text Explanation.
     * @return string
     */
    protected static function flag(string $class, string $symbol, string $text): string {
        return \html_writer::tag('span',
            \html_writer::tag('span', $symbol, ['aria-hidden' => 'true']) . \html_writer::tag('span', s($text), ['class' => 'accesshide']),
            ['class' => 'gaps-flag ' . $class, 'title' => $text]);
    }

    /**
     * The key under the break-out table: what the symbols mean and what "usual time" is for this quiz.
     *
     * @param array $stats Quiz-wide pace statistics.
     * @return string HTML.
     */
    protected static function key(array $stats): string {
        $numbers = self::pace_numbers();
        if ($stats['count'] >= pace::MIN_ATTEMPTS && $stats['median'] !== null) {
            $usual = get_string('usualmedian', 'quiz_gaps', (object) [
                'time' => pace::format_duration((int) round($stats['median'])), 'count' => $stats['count']]);
        } else {
            $usual = get_string('usualfallback', 'quiz_gaps', (object) [
                'seconds' => pace::FALLBACK_SECONDS_PER_QUESTION, 'min' => pace::MIN_ATTEMPTS, 'count' => $stats['count']]);
        }
        return \html_writer::tag('p',
            s('⚡ ' . get_string('rushedtip', 'quiz_gaps', $numbers) . '  ↻ ' . get_string('retrytip', 'quiz_gaps', $numbers) .
                '  ' . $usual . ' ' . get_string('timenote', 'quiz_gaps')), ['class' => 'text-muted small mb-0 gaps-pace-key']);
    }
}
