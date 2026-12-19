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
 * Question outcomes broken down by question type and by level (the "Level 1/2/3" question tag).
 *
 * @package   quiz_gaps
 * @copyright 2026 Revize 365
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quiz_gaps;

defined('MOODLE_INTERNAL') || die();

/**
 * Two horizontal stacked bar charts (question type, level) for all students in the selected group, plus data tables.
 *
 * Same rules as the rest of the report: every percentage is a share of all questions in that bar, a question that
 * was not answered counts as incorrect, and the whole-number percentages of each bar total 100.
 */
class breakdown {
    /** @var string Pattern for the level tag. Matches "Level 1", "level 2", "LEVEL3". */
    const LEVEL_PATTERN = '/^\s*level\s*([123])\s*$/i';
    /** @var string Key of the bucket for questions without exactly one level tag. */
    const NOLEVEL = 'none';

    /**
     * SQL: final outcome counts per question, for the students in the selected group. Pure string building.
     *
     * @param string $enrolledjoins JOIN clauses restricting {user} u to the students to show.
     * @param string $enrolledwhere Matching WHERE condition (may be empty).
     * @return string Needs :gapsquiz and :gapsfinished plus the enrolment parameters.
     */
    public static function get_sql(string $enrolledjoins, string $enrolledwhere): string {
        $count = function (array $states, string $alias): string {
            return "SUM(CASE WHEN qas.state IN ('" . implode("', '", $states) . "') THEN 1 ELSE 0 END) AS $alias";
        };
        $where = trim($enrolledwhere) === '' ? '1 = 1' : $enrolledwhere;
        return "SELECT qna.questionid, q.qtype,
                       " . $count(gaps_table::STATES_CORRECT, 'numcorrect') . ",
                       " . $count(gaps_table::STATES_PARTIAL, 'numpartial') . ",
                       " . $count(gaps_table::STATES_INCORRECT, 'numincorrect') . ",
                       " . $count(gaps_table::STATES_PENDING, 'numpending') . ",
                       " . $count(gaps_table::STATES_NOTANSWERED, 'numnotanswered') . "
                  FROM {user} u $enrolledjoins
                  JOIN {quiz_attempts} qa ON qa.userid = u.id AND qa.quiz = :gapsquiz AND qa.state = :gapsfinished
                   AND qa.preview = 0
                  JOIN {question_attempts} qna ON qna.questionusageid = qa.uniqueid
                  JOIN {question_attempt_steps} qas ON qas.questionattemptid = qna.id
                   AND qas.sequencenumber = (SELECT MAX(qas2.sequencenumber)
                                               FROM {question_attempt_steps} qas2
                                              WHERE qas2.questionattemptid = qna.id)
                  JOIN {question} q ON q.id = qna.questionid
                 WHERE $where
              GROUP BY qna.questionid, q.qtype";
    }

    /**
     * Tag names of the given questions.
     *
     * @param int[] $questionids Question ids.
     * @return string[][] Tag names keyed by question id.
     */
    public static function load_tags(array $questionids): array {
        global $DB;
        $tags = [];
        foreach (array_chunk(array_values(array_unique($questionids)), 500) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'gq');
            $records = $DB->get_recordset_sql(
                "SELECT ti.id, ti.itemid, t.rawname
                   FROM {tag_instance} ti
                   JOIN {tag} t ON t.id = ti.tagid
                  WHERE ti.component = 'core_question' AND ti.itemtype = 'question' AND ti.itemid $insql", $params);
            foreach ($records as $record) {
                $tags[$record->itemid][] = $record->rawname;
            }
            $records->close();
        }
        return $tags;
    }

    /**
     * The level of a question from its tags.
     *
     * @param string[] $tagnames Tag names of the question.
     * @return int|null 1, 2 or 3; null when there is no level tag, or the tags disagree.
     */
    public static function level_of(array $tagnames): ?int {
        $levels = [];
        foreach ($tagnames as $name) {
            if (preg_match(self::LEVEL_PATTERN, $name, $match)) {
                $levels[(int) $match[1]] = true;
            }
        }
        return count($levels) === 1 ? (int) array_key_first($levels) : null;
    }

    /**
     * Add the per-question counts up by question type and by level. Not answered counts as incorrect.
     *
     * @param \stdClass[] $rows Rows from get_sql(): questionid, qtype and the outcome counts.
     * @param string[][] $tags Tag names keyed by question id.
     * @return array ['types' => counts keyed by qtype, 'levels' => counts keyed by 1, 2, 3 or NOLEVEL]. Counts:
     *               correct, partial, incorrect (including not answered), pending, notanswered.
     */
    public static function aggregate(array $rows, array $tags): array {
        $empty = ['correct' => 0, 'partial' => 0, 'incorrect' => 0, 'pending' => 0, 'notanswered' => 0];
        $result = ['types' => [], 'levels' => []];
        foreach ($rows as $row) {
            $level = self::level_of($tags[$row->questionid] ?? []) ?? self::NOLEVEL;
            foreach ([['types', $row->qtype], ['levels', $level]] as [$group, $key]) {
                if (!isset($result[$group][$key])) {
                    $result[$group][$key] = $empty;
                }
                $bucket = &$result[$group][$key];
                $bucket['correct'] += (int) $row->numcorrect;
                $bucket['partial'] += (int) $row->numpartial;
                $bucket['incorrect'] += (int) $row->numincorrect + (int) $row->numnotanswered;
                $bucket['pending'] += (int) $row->numpending;
                $bucket['notanswered'] += (int) $row->numnotanswered;
                unset($bucket);
            }
        }
        return $result;
    }

    /**
     * Readable name of a question type.
     *
     * @param string $qtype Question type, for example multichoice.
     * @return string
     */
    public static function qtype_label(string $qtype): string {
        if (get_string_manager()->string_exists('pluginname', 'qtype_' . $qtype)) {
            return get_string('pluginname', 'qtype_' . $qtype);
        }
        return $qtype;
    }

    /**
     * Turn aggregated buckets into ordered chart categories.
     *
     * @param array $buckets Counts keyed by category key.
     * @param string[] $labels Display name keyed by category key, in the order to show them.
     * @param array[] $outcomes From charts::get_outcomes().
     * @return \stdClass[] name, total, notanswered, counts, percents
     */
    public static function categories(array $buckets, array $labels, array $outcomes): array {
        $categories = [];
        foreach ($labels as $key => $label) {
            if (!isset($buckets[$key])) {
                continue;
            }
            $counts = [];
            foreach ($outcomes as $outcome => $def) {
                $counts[$outcome] = $buckets[$key][$outcome];
            }
            $total = array_sum($counts);
            if ($total === 0) {
                continue;
            }
            $categories[] = (object) ['name' => $label, 'total' => $total, 'notanswered' => $buckets[$key]['notanswered'],
                'counts' => $counts, 'percents' => percentages::split($counts)];
        }
        return $categories;
    }

    /**
     * Render both charts with their data tables.
     *
     * @param \stdClass[] $rows Rows from get_sql().
     * @param bool $showpending Whether answers awaiting marking are a separate outcome.
     * @return string HTML.
     */
    public static function render(array $rows, bool $showpending): string {
        global $PAGE;
        if (!$rows) {
            return '';
        }
        $outcomes = charts::get_outcomes($showpending);
        $buckets = self::aggregate($rows, self::load_tags(array_map(function ($row) {
            return (int) $row->questionid;
        }, $rows)));

        // Question types: most questions first.
        $typecounts = [];
        foreach ($buckets['types'] as $qtype => $counts) {
            $typecounts[$qtype] = array_sum($counts);
        }
        arsort($typecounts);
        $typelabels = [];
        foreach (array_keys($typecounts) as $qtype) {
            $typelabels[$qtype] = self::qtype_label((string) $qtype);
        }
        $levellabels = [1 => get_string('level1', 'quiz_gaps'), 2 => get_string('level2', 'quiz_gaps'),
            3 => get_string('level3', 'quiz_gaps'), self::NOLEVEL => get_string('nolevel', 'quiz_gaps')];

        $sections = [
            ['id' => 'type', 'title' => get_string('bytype', 'quiz_gaps'),
                'categories' => self::categories($buckets['types'], $typelabels, $outcomes), 'hint' => ''],
            ['id' => 'level', 'title' => get_string('bylevel', 'quiz_gaps'),
                'categories' => self::categories($buckets['levels'], $levellabels, $outcomes), 'hint' => ''],
        ];
        $levelkeys = array_keys($buckets['levels']);
        if ($levelkeys === [self::NOLEVEL]) {
            $sections[1]['hint'] = get_string('nolevelhint', 'quiz_gaps');
        }

        $config = ['bars' => []];
        $html = '';
        foreach ($sections as $section) {
            if (!$section['categories']) {
                continue;
            }
            $bar = self::bar_config($section['id'], $section['categories'], $outcomes);
            $config['bars'][] = $bar;
            $height = max(12, 4 + 3 * count($section['categories']));
            $html .= \html_writer::tag('div',
                \html_writer::tag('h3', s($section['title']), ['class' => 'h6 gaps-chart-title']) .
                \html_writer::tag('div',
                    \html_writer::tag('canvas', '', ['id' => $bar['canvasid'], 'role' => 'img',
                        'aria-label' => get_string('baralt', 'quiz_gaps', $section['title'])]),
                    ['class' => 'gaps-chart-box', 'style' => 'height: ' . $height . 'rem;']) .
                ($section['hint'] ? \html_writer::tag('p', s($section['hint']), ['class' => 'text-muted small mb-1']) : '') .
                charts::details(self::table($section['title'], $section['categories'], $outcomes)),
                ['class' => 'col-lg-6 mb-4']);
        }
        if (!$config['bars']) {
            return '';
        }
        $PAGE->requires->js_call_amd('quiz_gaps/charts', 'init', [$config]);
        return \html_writer::tag('div',
            \html_writer::tag('div', $html, ['class' => 'row']) .
            \html_writer::tag('p', get_string('breakdownnote', 'quiz_gaps'), ['class' => 'text-muted small']),
            ['class' => 'gaps-charts gaps-breakdown']);
    }

    /**
     * Chart data for one stacked bar chart.
     *
     * @param string $id Chart id part.
     * @param \stdClass[] $categories From categories().
     * @param array[] $outcomes Outcomes.
     * @return array
     */
    protected static function bar_config(string $id, array $categories, array $outcomes): array {
        $config = ['canvasid' => 'gaps-bar-' . $id . '-' . uniqid(), 'names' => [], 'titles' => [], 'footers' => [],
            'series' => [], 'axislabel' => get_string('percentofquestions', 'quiz_gaps')];
        foreach ($categories as $category) {
            $config['names'][] = $category->name;
            $config['titles'][] = get_string('questionsinbar', 'quiz_gaps',
                (object) ['name' => $category->name, 'total' => $category->total]);
            $config['footers'][] = $category->notanswered > 0
                ? get_string('notansweredtip', 'quiz_gaps', $category->notanswered) : '';
        }
        foreach ($outcomes as $key => $def) {
            $series = ['label' => $def['label'], 'color' => $def['color'], 'percents' => [], 'tips' => []];
            foreach ($categories as $category) {
                $series['percents'][] = $category->percents[$key];
                $series['tips'][] = charts::tip($def['label'], $category->counts[$key], $category->percents[$key]);
            }
            $config['series'][] = $series;
        }
        return $config;
    }

    /**
     * Data table behind a chart: same "n (p%)" cells as the other chart tables.
     *
     * @param string $title Caption.
     * @param \stdClass[] $categories From categories().
     * @param array[] $outcomes Outcomes.
     * @return string
     */
    protected static function table(string $title, array $categories, array $outcomes): string {
        $right = 'text-right text-end';
        $head = \html_writer::tag('th', '', ['scope' => 'col']);
        foreach ($outcomes as $def) {
            $head .= \html_writer::tag('th', s($def['label']), ['scope' => 'col', 'class' => $right . ' ' . $def['class']]);
        }
        $head .= \html_writer::tag('th', s(get_string('totalquestionscol', 'quiz_gaps')), ['scope' => 'col', 'class' => $right]);
        $head .= \html_writer::tag('th', s(get_string('notansweredincluded', 'quiz_gaps')), ['scope' => 'col', 'class' => $right]);
        $rows = '';
        foreach ($categories as $category) {
            $cells = \html_writer::tag('th', s($category->name), ['scope' => 'row']);
            foreach ($outcomes as $key => $def) {
                $cells .= \html_writer::tag('td', percentages::format($category->counts[$key], $category->percents[$key]),
                    ['class' => $right . ' ' . $def['class']]);
            }
            $cells .= \html_writer::tag('td', (string) $category->total, ['class' => $right]);
            $cells .= \html_writer::tag('td', (string) $category->notanswered, ['class' => $right]);
            $rows .= \html_writer::tag('tr', $cells);
        }
        return \html_writer::tag('table',
            \html_writer::tag('caption', s($title), ['class' => 'accesshide']) .
            \html_writer::tag('thead', \html_writer::tag('tr', $head)) . \html_writer::tag('tbody', $rows),
            ['class' => 'table table-sm generaltable gaps-chart-table']);
    }
}
