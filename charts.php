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
 * Charts for the Knowledge gaps report: a pie chart (all students) and a stacked column chart (one column per student).
 *
 * The canvases are drawn by the quiz_gaps/charts AMD module. Every piece of text the charts show (hover text, data
 * tables) is made here, once, so the pie, the column chart and the tables can never word things differently.
 *
 * @package   quiz_gaps
 * @copyright 2026 Revize 365
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quiz_gaps;

defined('MOODLE_INTERNAL') || die();

/**
 * Builds the HTML (and the data for the JavaScript) for the charts above the table.
 */
class charts {
    /** @var int Most students (all students in the selected group, including those with no attempts) the column chart will show. */
    const MAX_STUDENTS = 30;

    /**
     * The outcomes that are charted, in stacking order (bottom to top).
     *
     * Not answered is not a separate outcome: a question that was not answered counts as incorrect, because it shows
     * a gap in the student's knowledge. Every percentage is a share of ALL questions.
     *
     * @param bool $showpending Whether answers awaiting marking are a separate outcome.
     * @return array[] Keyed by outcome key.
     */
    public static function get_outcomes(bool $showpending): array {
        $outcomes = [
            'correct' => ['field' => 'numcorrect', 'label' => get_string('correct', 'quiz_gaps'),
                'color' => bands::COLOR_CORRECT, 'class' => 'gaps-correct'],
            'partial' => ['field' => 'numpartial', 'label' => get_string('partiallycorrect', 'quiz_gaps'),
                'color' => bands::COLOR_PARTIAL, 'class' => 'gaps-partial'],
            'incorrect' => ['field' => 'numincorrect', 'label' => get_string('incorrect', 'quiz_gaps'),
                'color' => bands::COLOR_INCORRECT, 'class' => 'gaps-incorrect'],
        ];
        if ($showpending) {
            $outcomes['pending'] = ['field' => 'numpending', 'label' => get_string('awaitingmarking', 'quiz_gaps'),
                'color' => bands::COLOR_PENDING, 'class' => 'gaps-pending'];
        }
        return $outcomes;
    }

    /**
     * Turn table rows into per-student chart data and overall totals.
     *
     * @param \stdClass[] $rows Rows from gaps_table::get_all_rows() (every student in the selected group).
     * @param array[] $outcomes From get_outcomes().
     * @return \stdClass Properties: students, totals, totalpercents, totalquestions, notanswered, notansweredstudents.
     */
    public static function summarise(array $rows, array $outcomes): \stdClass {
        $keys = array_keys($outcomes);
        $summary = (object) [
            'students' => [],
            'totals' => array_fill_keys($keys, 0),
            'totalpercents' => [],
            'totalquestions' => 0,
            'notanswered' => 0,
            'notansweredstudents' => 0,
        ];

        foreach ($rows as $row) {
            $counts = [];
            $notanswered = (int) $row->numnotanswered;
            foreach ($outcomes as $key => $def) {
                $counts[$key] = (int) $row->{$def['field']};
                if ($key === 'incorrect') {
                    // Not answered counts as incorrect.
                    $counts[$key] += $notanswered;
                }
                $summary->totals[$key] += $counts[$key];
            }
            $total = array_sum($counts);
            $summary->notanswered += $notanswered;
            if ($notanswered > 0) {
                $summary->notansweredstudents++;
            }

            if ((int) $row->numattempts === 0) {
                $state = 'noattempts';
            } else if ($total === 0) {
                $state = 'noanswers';
            } else {
                $state = 'ok';
            }
            $summary->students[] = (object) [
                'name' => fullname($row),
                'counts' => $counts,
                'percents' => percentages::split($counts),
                'total' => $total,
                'notanswered' => $notanswered,
                'state' => $state,
            ];
        }

        $summary->totalquestions = array_sum($summary->totals);
        $summary->totalpercents = percentages::split($summary->totals);
        return $summary;
    }

    /**
     * Render the charts and the matching data tables, and load the JavaScript.
     *
     * @param \stdClass[] $rows Rows from gaps_table::get_all_rows().
     * @param bool $showpending Whether answers awaiting marking are a separate outcome.
     * @return string HTML.
     */
    public static function render(array $rows, bool $showpending): string {
        global $PAGE;

        $outcomes = self::get_outcomes($showpending);
        $summary = self::summarise($rows, $outcomes);

        if ($summary->totalquestions === 0) {
            return \html_writer::tag('p', get_string('nochartdata', 'quiz_gaps'), ['class' => 'text-muted gaps-nochart']);
        }

        $config = ['pie' => self::pie_config($outcomes, $summary)];
        $pieid = $config['pie']['canvasid'];

        $left = \html_writer::tag('h3', get_string('chartoverall', 'quiz_gaps'), ['class' => 'h6 gaps-chart-title']) .
            \html_writer::tag('div',
                \html_writer::tag('canvas', '', ['id' => $pieid, 'role' => 'img',
                    'aria-label' => get_string('piealt', 'quiz_gaps', implode('; ', $config['pie']['tips']))]),
                ['class' => 'gaps-chart-box gaps-chart-pie']) .
            self::details(self::pie_table($outcomes, $summary));

        if (count($summary->students) > self::MAX_STUDENTS) {
            // Too many students for a readable column chart. Every student counts, including those with no attempts.
            $right = \html_writer::tag('div',
                \html_writer::tag('p', get_string('toomanyresults', 'quiz_gaps'), ['class' => 'mb-1 font-weight-bold fw-bold']) .
                \html_writer::tag('p', get_string('toomanyhint', 'quiz_gaps', self::MAX_STUDENTS), ['class' => 'mb-0 small']),
                ['class' => 'alert alert-info gaps-toomany', 'role' => 'status']);
        } else {
            $config['column'] = self::column_config($outcomes, $summary);
            $right = \html_writer::tag('h3', get_string('chartstudents', 'quiz_gaps'), ['class' => 'h6 gaps-chart-title']) .
                \html_writer::tag('div',
                    \html_writer::tag('canvas', '', ['id' => $config['column']['canvasid'], 'role' => 'img',
                        'aria-label' => get_string('columnalt', 'quiz_gaps')]),
                    ['class' => 'gaps-chart-box gaps-chart-column']) .
                self::details(self::column_table($outcomes, $summary));
        }

        $note = get_string('chartnote', 'quiz_gaps');
        if ($summary->notanswered > 0) {
            $note .= ' ' . get_string('chartnote_notanswered', 'quiz_gaps',
                (object) ['questions' => $summary->notanswered, 'students' => $summary->notansweredstudents]);
        }

        $PAGE->requires->js_call_amd('quiz_gaps/charts', 'init', [$config]);

        return \html_writer::tag('div',
            \html_writer::tag('div',
                \html_writer::tag('div', $left, ['class' => 'col-lg-4 mb-4']) .
                \html_writer::tag('div', $right, ['class' => 'col-lg-8 mb-4']),
                ['class' => 'row']) .
            \html_writer::tag('p', $note, ['class' => 'text-muted small']),
            ['class' => 'gaps-charts']);
    }

    /**
     * "Correct: 11 (29%)". The one wording used for hover text, tables and screen readers.
     *
     * @param string $label Outcome label.
     * @param int $count Questions.
     * @param int $percent Whole-number percentage.
     * @return string
     */
    protected static function tip(string $label, int $count, int $percent): string {
        return $label . ': ' . percentages::format($count, $percent);
    }

    /**
     * Data for the pie chart.
     *
     * @param array[] $outcomes Outcomes.
     * @param \stdClass $summary From summarise().
     * @return array
     */
    protected static function pie_config(array $outcomes, \stdClass $summary): array {
        $config = ['canvasid' => 'gaps-pie-' . uniqid(), 'labels' => [], 'counts' => [], 'colors' => [], 'tips' => [],
            'footer' => ''];
        foreach ($outcomes as $key => $def) {
            $config['labels'][] = $def['label'];
            $config['counts'][] = $summary->totals[$key];
            $config['colors'][] = $def['color'];
            $config['tips'][] = self::tip($def['label'], $summary->totals[$key], $summary->totalpercents[$key]);
        }
        if ($summary->notanswered > 0) {
            $config['footer'] = get_string('notansweredtip', 'quiz_gaps', $summary->notanswered);
        }
        return $config;
    }

    /**
     * Data for the stacked column chart.
     *
     * @param array[] $outcomes Outcomes.
     * @param \stdClass $summary From summarise().
     * @return array
     */
    protected static function column_config(array $outcomes, \stdClass $summary): array {
        $config = [
            'canvasid' => 'gaps-column-' . uniqid(),
            'names' => [], 'states' => [], 'statetexts' => [], 'footers' => [], 'series' => [],
            'placeholderlabel' => get_string('nodata', 'quiz_gaps'),
            'axislabel' => get_string('percentofquestions', 'quiz_gaps'),
        ];
        foreach ($summary->students as $student) {
            $config['names'][] = $student->name;
            $config['states'][] = $student->state;
            $config['statetexts'][] = [
                'ok' => '',
                'noattempts' => get_string('nosubmittedattempts', 'quiz_gaps'),
                'noanswers' => get_string('noquestions', 'quiz_gaps'),
            ][$student->state];
            $config['footers'][] = ($student->notanswered > 0 && $student->state !== 'noattempts')
                ? get_string('notansweredtip', 'quiz_gaps', $student->notanswered) : '';
        }
        foreach ($outcomes as $key => $def) {
            $series = ['label' => $def['label'], 'color' => $def['color'], 'percents' => [], 'tips' => []];
            foreach ($summary->students as $student) {
                $series['percents'][] = $student->state === 'ok' ? $student->percents[$key] : 0;
                $series['tips'][] = $student->state === 'ok'
                    ? self::tip($def['label'], $student->counts[$key], $student->percents[$key]) : '';
            }
            $config['series'][] = $series;
        }
        return $config;
    }

    /**
     * Wrap a chart data table so it can be opened and closed without JavaScript.
     *
     * @param string $table Table HTML.
     * @return string
     */
    protected static function details(string $table): string {
        return \html_writer::tag('details',
            \html_writer::tag('summary', get_string('showchartdata', 'quiz_gaps'), ['class' => 'gaps-chart-summary']) . $table,
            ['class' => 'gaps-chart-data mt-2']);
    }

    /**
     * The pie chart's data table: outcomes down the side, "questions (percent)" in the cells.
     *
     * @param array[] $outcomes Outcomes.
     * @param \stdClass $summary From summarise().
     * @return string
     */
    protected static function pie_table(array $outcomes, \stdClass $summary): string {
        $right = 'text-right text-end';
        $rows = '';
        foreach ($outcomes as $key => $def) {
            $rows .= \html_writer::tag('tr',
                \html_writer::tag('th',
                    \html_writer::tag('span', '', ['class' => 'gaps-swatch', 'style' => 'background-color: ' . $def['color'] . ';']) .
                    s($def['label']), ['scope' => 'row']) .
                \html_writer::tag('td', percentages::format($summary->totals[$key], $summary->totalpercents[$key]),
                    ['class' => $right]));
        }
        $rows .= \html_writer::tag('tr',
            \html_writer::tag('th', s(get_string('totalquestions', 'quiz_gaps')), ['scope' => 'row']) .
            \html_writer::tag('td', percentages::format($summary->totalquestions, 100), ['class' => $right]),
            ['class' => 'gaps-total']);
        $rows .= \html_writer::tag('tr',
            \html_writer::tag('th', s(get_string('notansweredincluded', 'quiz_gaps')), ['scope' => 'row']) .
            \html_writer::tag('td', (string) $summary->notanswered, ['class' => $right]));

        return \html_writer::tag('table',
            \html_writer::tag('caption', s(get_string('chartoverall', 'quiz_gaps')), ['class' => 'accesshide']) .
            \html_writer::tag('thead', \html_writer::tag('tr',
                \html_writer::tag('th', s(get_string('outcome', 'quiz_gaps')), ['scope' => 'col']) .
                \html_writer::tag('th', s(get_string('questionspercent', 'quiz_gaps')), ['scope' => 'col', 'class' => $right]))) .
            \html_writer::tag('tbody', $rows),
            ['class' => 'table table-sm generaltable gaps-chart-table']);
    }

    /**
     * The column chart's data table: students down the side, the same "questions (percent)" cells as the pie table,
     * and a last row of totals that matches the pie table.
     *
     * @param array[] $outcomes Outcomes.
     * @param \stdClass $summary From summarise().
     * @return string
     */
    protected static function column_table(array $outcomes, \stdClass $summary): string {
        $right = 'text-right text-end';
        $head = \html_writer::tag('th', s(get_string('student', 'quiz_gaps')), ['scope' => 'col']);
        foreach ($outcomes as $def) {
            $head .= \html_writer::tag('th', s($def['label']), ['scope' => 'col', 'class' => $right . ' ' . $def['class']]);
        }
        $head .= \html_writer::tag('th', s(get_string('totalquestionscol', 'quiz_gaps')), ['scope' => 'col', 'class' => $right]);
        $head .= \html_writer::tag('th', s(get_string('notansweredincluded', 'quiz_gaps')), ['scope' => 'col', 'class' => $right]);

        $rows = '';
        foreach ($summary->students as $student) {
            $name = s($student->name);
            if ($student->state === 'noattempts') {
                $name .= \html_writer::tag('span', s(get_string('noattempts', 'quiz_gaps')), ['class' => 'gaps-noattempts']);
            }
            $cells = \html_writer::tag('th', $name, ['scope' => 'row']);
            foreach ($outcomes as $key => $def) {
                $cells .= \html_writer::tag('td',
                    $student->state === 'ok' ? percentages::format($student->counts[$key], $student->percents[$key]) : '–',
                    ['class' => $right . ' ' . $def['class']]);
            }
            $cells .= \html_writer::tag('td', (string) $student->total, ['class' => $right]);
            $cells .= \html_writer::tag('td', (string) $student->notanswered, ['class' => $right]);
            $rows .= \html_writer::tag('tr', $cells);
        }

        $cells = \html_writer::tag('th', s(get_string('allstudentsshown', 'quiz_gaps')), ['scope' => 'row']);
        foreach ($outcomes as $key => $def) {
            $cells .= \html_writer::tag('td', percentages::format($summary->totals[$key], $summary->totalpercents[$key]),
                ['class' => $right . ' ' . $def['class']]);
        }
        $cells .= \html_writer::tag('td', (string) $summary->totalquestions, ['class' => $right]);
        $cells .= \html_writer::tag('td', (string) $summary->notanswered, ['class' => $right]);
        $rows .= \html_writer::tag('tr', $cells, ['class' => 'gaps-total']);

        return \html_writer::tag('table',
            \html_writer::tag('caption', s(get_string('chartstudents', 'quiz_gaps')), ['class' => 'accesshide']) .
            \html_writer::tag('thead', \html_writer::tag('tr', $head)) .
            \html_writer::tag('tbody', $rows),
            ['class' => 'table table-sm generaltable gaps-chart-table']);
    }
}
