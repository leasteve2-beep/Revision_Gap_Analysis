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
 * Table of per-student question outcomes for the Knowledge gaps report.
 *
 * @package   quiz_gaps
 * @copyright 2026 Revize 365
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quiz_gaps;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/tablelib.php');

/**
 * One row per student: finished attempts and the final outcome of each question in them.
 */
class gaps_table extends \table_sql {

    /** @var string[] Final question states that count as correct. */
    const STATES_CORRECT = ['gradedright', 'mangrright'];
    /** @var string[] Final question states that count as partially correct. */
    const STATES_PARTIAL = ['gradedpartial', 'mangrpartial'];
    /** @var string[] Final question states that count as incorrect. */
    const STATES_INCORRECT = ['gradedwrong', 'mangrwrong'];
    /** @var string[] Final question states for answers a teacher still has to mark. */
    const STATES_PENDING = ['needsgrading'];
    /** @var string[] Final question states for questions the student did not answer. */
    const STATES_NOTANSWERED = ['gaveup', 'mangaveup'];

    /** @var \context_course Course context, used when formatting group names. */
    protected $coursecontext;

    /** @var \cm_info|\stdClass Course module. */
    protected $cm;

    /** @var \stdClass[][] Groups per user id, loaded for the rows on the current page. */
    protected $usergroups = [];

    /** @var \stdClass The enrolled-users join pieces and the quiz id, kept for the question type / level breakdown. */
    protected $enrolment;

    /** @var bool Whether the awaiting-marking column is shown. */
    public $showpending = false;

    /** @var string[] Unpaged copies of the query, used by get_all_rows() for the charts. */
    protected $basefields = '';
    protected $basefrom = '';
    protected $basewhere = '';
    /** @var array Query parameters for the copies above. */
    protected $baseparams = [];

    /**
     * Build the SQL pieces. Pure string building so it can be tested without Moodle.
     *
     * @param string $enrolledjoins JOIN clauses that restrict {user} u to the students to show.
     * @param string $enrolledwhere WHERE conditions that go with those joins (may be empty).
     * @return string[] [fields, from, where, countfrom]
     */
    public static function get_sql_parts(string $enrolledjoins, string $enrolledwhere): array {
        $list = function (array $states): string {
            return "'" . implode("', '", $states) . "'";
        };
        $count = function (array $states, string $alias) use ($list): string {
            return "SUM(CASE WHEN qas.state IN (" . $list($states) . ") THEN 1 ELSE 0 END) AS $alias";
        };

        // The final step of each question attempt holds its final state.
        $aggregate = "SELECT qa.userid,
                             COUNT(DISTINCT qa.id) AS numattempts,
                             MIN(qa.timefinish - qa.timestart) AS besttime,
                             MAX(qa.id) AS lastattemptid,
                             " . $count(self::STATES_CORRECT, 'numcorrect') . ",
                             " . $count(self::STATES_PARTIAL, 'numpartial') . ",
                             " . $count(self::STATES_INCORRECT, 'numincorrect') . ",
                             " . $count(self::STATES_PENDING, 'numpending') . ",
                             " . $count(self::STATES_NOTANSWERED, 'numnotanswered') . "
                        FROM {quiz_attempts} qa
                        JOIN {question_attempts} qna ON qna.questionusageid = qa.uniqueid
                        JOIN {question_attempt_steps} qas ON qas.questionattemptid = qna.id
                         AND qas.sequencenumber = (SELECT MAX(qas2.sequencenumber)
                                                     FROM {question_attempt_steps} qas2
                                                    WHERE qas2.questionattemptid = qna.id)
                       WHERE qa.quiz = :gapsquiz AND qa.state = :gapsfinished AND qa.preview = 0
                    GROUP BY qa.userid";

        $namefields = implode(', ', array_map(function ($field) {
            return 'u.' . $field;
        }, \core_user\fields::get_name_fields()));

        $answered = 'COALESCE(agg.numcorrect, 0) + COALESCE(agg.numpartial, 0) + COALESCE(agg.numincorrect, 0)
                    + COALESCE(agg.numpending, 0)';

        $fields = "u.id, $namefields,
                   COALESCE(agg.numattempts, 0) AS numattempts,
                   agg.besttime AS besttime,
                   (lastqa.timefinish - lastqa.timestart) AS lasttime,
                   $answered AS numanswered,
                   COALESCE(agg.numcorrect, 0) AS numcorrect,
                   COALESCE(agg.numpartial, 0) AS numpartial,
                   COALESCE(agg.numincorrect, 0) AS numincorrect,
                   COALESCE(agg.numnotanswered, 0) AS numnotanswered,
                   COALESCE(agg.numpending, 0) AS numpending,
                   CASE WHEN ($answered) + COALESCE(agg.numnotanswered, 0) = 0 THEN NULL
                        ELSE 100.0 * COALESCE(agg.numcorrect, 0) / (($answered) + COALESCE(agg.numnotanswered, 0))
                   END AS numcompetency";

        $countfrom = "{user} u $enrolledjoins";
        $from = "$countfrom LEFT JOIN ($aggregate) agg ON agg.userid = u.id
                 LEFT JOIN {quiz_attempts} lastqa ON lastqa.id = agg.lastattemptid";
        $where = trim($enrolledwhere) === '' ? '1 = 1' : $enrolledwhere;

        return [$fields, $from, $where, $countfrom];
    }

    /**
     * Constructor.
     *
     * @param string $uniqueid Table id.
     * @param \stdClass $quiz The quiz.
     * @param \cm_info|\stdClass $cm The course module.
     * @param \stdClass $course The course.
     * @param \context_module $context The quiz context.
     * @param int $currentgroup Group id, or 0 for all students.
     * @param \moodle_url $baseurl Page URL.
     * @param bool $downloading Whether the table is being exported (adds the two time columns, in seconds).
     */
    public function __construct(string $uniqueid, \stdClass $quiz, $cm, $course,
            \context_module $context, int $currentgroup, \moodle_url $baseurl, bool $downloading = false) {
        global $DB;
        parent::__construct($uniqueid);

        $this->cm = $cm;
        $this->coursecontext = \context_course::instance($course->id);

        // Students: enrolled (active) users who can attempt this quiz, limited to the group if one is chosen.
        $enrolled = get_enrolled_with_capabilities_join($context, '',
                ['mod/quiz:attempt', 'mod/quiz:reviewmyattempts'], $currentgroup > 0 ? $currentgroup : 0, true);

        [$fields, $from, $where, $countfrom] = self::get_sql_parts($enrolled->joins, $enrolled->wheres);

        $params = $enrolled->params + [
            'gapsquiz' => $quiz->id,
            'gapsfinished' => \mod_quiz\quiz_attempt::FINISHED,
        ];
        $this->enrolment = (object) ['joins' => $enrolled->joins, 'wheres' => $enrolled->wheres,
            'params' => $enrolled->params, 'quizid' => $quiz->id];
        $this->set_sql($fields, $from, $where, $params);
        $this->basefields = $fields;
        $this->basefrom = $from;
        $this->basewhere = $where;
        $this->baseparams = $params;
        $this->set_count_sql("SELECT COUNT(1) FROM $countfrom WHERE $where", $enrolled->params);

        // Only show the awaiting-marking column when something is actually waiting.
        $showpending = $DB->record_exists_sql(
            "SELECT 1
               FROM {quiz_attempts} qa
               JOIN {question_attempts} qna ON qna.questionusageid = qa.uniqueid
               JOIN {question_attempt_steps} qas ON qas.questionattemptid = qna.id
                AND qas.sequencenumber = (SELECT MAX(qas2.sequencenumber)
                                            FROM {question_attempt_steps} qas2
                                           WHERE qas2.questionattemptid = qna.id)
              WHERE qa.quiz = :quizid AND qa.state = :finished AND qa.preview = 0
                AND qas.state IN ('" . implode("', '", self::STATES_PENDING) . "')",
            ['quizid' => $quiz->id, 'finished' => \mod_quiz\quiz_attempt::FINISHED]);

        $columns = ['fullname', 'groups', 'numattempts', 'numanswered', 'numcorrect', 'numpartial', 'numincorrect'];
        $headers = [
            get_string('fullnameuser'),
            get_string('groups', 'quiz_gaps'),
            get_string('quizattempts', 'quiz_gaps'),
            get_string('questionsanswered', 'quiz_gaps'),
            get_string('correct', 'quiz_gaps'),
            get_string('partiallycorrect', 'quiz_gaps'),
            get_string('incorrect', 'quiz_gaps'),
        ];
        if ($showpending) {
            $columns[] = 'numpending';
            $headers[] = get_string('awaitingmarking', 'quiz_gaps');
        }
        $columns[] = 'numnotanswered';
        $headers[] = get_string('notanswered', 'quiz_gaps');
        $columns[] = 'numcompetency';
        $headers[] = get_string('competency', 'quiz_gaps');
        if ($downloading) {
            // On screen the times sit under the competency bar; the export gets their own columns, in seconds.
            $columns[] = 'besttime';
            $headers[] = get_string('quickestseconds', 'quiz_gaps');
            $columns[] = 'lasttime';
            $headers[] = get_string('latestseconds', 'quiz_gaps');
        }

        $this->define_columns($columns);
        $this->define_headers($headers);
        $this->define_baseurl($baseurl);
        $this->showpending = $showpending;

        $this->sortable(true, 'lastname', SORT_ASC);
        $this->no_sorting('groups');
        $this->collapsible(false);
        $this->is_downloadable(true);
        $this->show_download_buttons_at([TABLE_P_BOTTOM]);
        $this->set_attribute('class', 'generaltable generalbox table table-striped table-hover');
        $this->set_caption(get_string('gaps', 'quiz_gaps'), ['class' => 'accesshide']);
        // One call per column: column_class() replaces rather than appends.
        $number = 'text-right text-end';
        $this->column_class('numattempts', $number);
        $this->column_class('numanswered', $number);
        $this->column_class('numcorrect', "$number gaps-correct");
        $this->column_class('numpartial', "$number gaps-partial");
        $this->column_class('numincorrect', "$number gaps-incorrect");
        $this->column_class('numpending', "$number gaps-pending");
        $this->column_class('numnotanswered', "$number gaps-notanswered");
        $this->column_class('numcompetency', 'gaps-competency-col');
    }

    /**
     * Stable ordering, so pages do not shuffle when many students tie on a count.
     *
     * @return string
     */
    public function get_sql_sort() {
        $sort = parent::get_sql_sort();
        return $sort ? $sort . ', u.id' : 'u.lastname, u.firstname, u.id';
    }

    /**
     * Run the query, then load the groups for the students on this page.
     *
     * @param int $pagesize Page size.
     * @param bool $useinitialsbar Whether to show the first/last name filter.
     */
    public function query_db($pagesize, $useinitialsbar = true) {
        global $DB;
        parent::query_db($pagesize, $useinitialsbar);

        $this->usergroups = [];
        if (empty($this->rawdata)) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($this->rawdata), SQL_PARAMS_NAMED, 'gu');
        $params['courseid'] = $this->coursecontext->instanceid;
        $join = '';
        if (!empty($this->cm->groupingid)) {
            $join = 'JOIN {groupings_groups} gg ON gg.groupid = g.id AND gg.groupingid = :groupingid';
            $params['groupingid'] = $this->cm->groupingid;
        }
        $groups = $DB->get_recordset_sql(
            "SELECT gm.id AS membershipid, gm.userid, g.id, g.name
               FROM {groups_members} gm
               JOIN {groups} g ON g.id = gm.groupid
               $join
              WHERE g.courseid = :courseid AND gm.userid $insql
           ORDER BY g.name, g.id", $params);
        foreach ($groups as $group) {
            $this->usergroups[$group->userid][] = $group->name;
        }
        $groups->close();
    }

    /**
     * All students in the selected group, unpaged and ignoring the name filter. Used for the charts.
     *
     * @return \stdClass[] Rows keyed by user id.
     */
    public function get_all_rows(): array {
        global $DB;
        return $DB->get_records_sql(
            "SELECT {$this->basefields} FROM {$this->basefrom} WHERE {$this->basewhere}
          ORDER BY u.lastname, u.firstname, u.id", $this->baseparams);
    }

    /**
     * The students' enrolment SQL pieces and the quiz id, for the skipped-questions tab.
     *
     * @return \stdClass joins, wheres, params, quizid.
     */
    public function get_enrolment(): \stdClass {
        return $this->enrolment;
    }

    /**
     * Final outcome counts per question for every student in the selected group (unpaged, ignoring the name filter).
     * Used for the question type and level charts.
     *
     * @return \stdClass[] questionid, qtype and outcome counts.
     */
    public function get_breakdown_rows(): array {
        global $DB;
        $params = $this->enrolment->params + [
            'gapsquiz' => $this->enrolment->quizid,
            'gapsfinished' => \mod_quiz\quiz_attempt::FINISHED,
        ];
        return array_values($DB->get_records_sql(
            breakdown::get_sql($this->enrolment->joins, $this->enrolment->wheres), $params));
    }

    /**
     * Competency column: correct answers as a percentage of ALL questions, where questions that were not answered
     * count as incorrect. Shown as a coloured bar. Uses the same rounding as the charts.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_numcompetency($row) {
        $pct = percentages::competency((int) $row->numcorrect, (int) $row->numpartial, (int) $row->numincorrect,
            (int) $row->numpending, (int) $row->numnotanswered);
        if ($this->is_downloading()) {
            return $pct === null ? '' : $pct;
        }
        $times = '';
        if ((int) $row->numattempts > 0 && $row->besttime !== null && $row->lasttime !== null) {
            $line = function (string $label, $seconds): string {
                return \html_writer::div(s(get_string($label, 'quiz_gaps')) . ' ' .
                    \html_writer::tag('strong', s(pace::format_duration((int) $seconds))));
            };
            $times = \html_writer::div($line('quickest', $row->besttime) . $line('latest', $row->lasttime),
                'gaps-times small text-muted');
        }
        return competency::bar($pct) . $times;
    }

    /**
     * Export only: quickest attempt, in seconds.
     *
     * @param \stdClass $row Row.
     * @return int|string
     */
    public function col_besttime($row) {
        return $row->besttime === null ? '' : max(0, (int) $row->besttime);
    }

    /**
     * Export only: most recent attempt, in seconds.
     *
     * @param \stdClass $row Row.
     * @return int|string
     */
    public function col_lasttime($row) {
        return $row->lasttime === null ? '' : max(0, (int) $row->lasttime);
    }

    /**
     * Submitted attempts. On screen, a button that opens the student's attempts under this row.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_numattempts($row) {
        $count = (int) $row->numattempts;
        if ($this->is_downloading() || $count === 0) {
            return $count;
        }
        $name = fullname($row);
        return \html_writer::tag('button', $count, [
            'type' => 'button',
            'class' => 'btn btn-link p-0 gaps-attempts-toggle',
            'data-userid' => $row->id,
            'aria-expanded' => 'false',
            'title' => get_string('showattempts', 'quiz_gaps', $name),
            'aria-label' => get_string('showattempts', 'quiz_gaps', $name),
        ]);
    }

    /**
     * Group(s) column. A student can be in several groups.
     *
     * @param \stdClass $row Row.
     * @return string
     */
    public function col_groups($row) {
        if (empty($this->usergroups[$row->id])) {
            return '';
        }
        $names = array_map(function ($name) {
            return format_string($name, true, ['context' => $this->coursecontext, 'escape' => !$this->is_downloading()]);
        }, $this->usergroups[$row->id]);
        return implode(', ', $names);
    }
}
