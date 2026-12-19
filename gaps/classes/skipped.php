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
 * The "Skipped questions" tab: where, in what and by whom questions are left blank.
 *
 * It shows patterns that may explain why (running out of time near the end, avoiding questions that need recall,
 * clicking through quickly). A pattern is a prompt for the teacher to ask, not proof of the cause.
 *
 * @package   quiz_gaps
 * @copyright 2026 Revize 365
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quiz_gaps;

defined('MOODLE_INTERNAL') || die();

/**
 * Queries, aggregation and rendering for the skipped-questions tab.
 */
class skipped {
    /** @var int A question must have been drawn at least this often to appear in the most-skipped table. */
    const MIN_DRAWN = 5;
    /** @var int Rows in the most-skipped questions table. */
    const QUESTION_LIMIT = 15;
    /** @var int Rows in the student table. */
    const STUDENT_LIMIT = 50;
    /** @var int A student leaving this percentage or more blank gets an amber badge. */
    const WARN_PERCENT = 20;
    /** @var int ... and this percentage or more a red badge. */
    const HIGH_PERCENT = 40;
    /** @var int Share (percent) of a student's blanks that must sit in one part of the quiz to call it "mostly". */
    const DOMINANT_PERCENT = 70;

    /**
     * Common FROM / JOIN / WHERE for the three queries: final step of each graded question attempt of finished
     * attempts by the selected students. Ungraded items such as descriptions are left out.
     *
     * @param string $enrolledjoins JOIN clauses restricting {user} u.
     * @param string $enrolledwhere WHERE condition (may be empty).
     * @param int $level 0 = attempts only, 1 = also the question, 2 = also its question bank entry.
     * @return string
     */
    protected static function from_where(string $enrolledjoins, string $enrolledwhere, int $level): string {
        $where = trim($enrolledwhere) === '' ? '1 = 1' : $enrolledwhere;
        $question = $level >= 1 ? "
                  JOIN {question} q ON q.id = qna.questionid" : '';
        $question .= $level >= 2 ? "
                  JOIN {question_versions} qv ON qv.questionid = q.id
                  JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid" : '';
        return "FROM {user} u $enrolledjoins
                  JOIN {quiz_attempts} qa ON qa.userid = u.id AND qa.quiz = :gapsquiz AND qa.state = :gapsfinished
                   AND qa.preview = 0
                  JOIN {question_attempts} qna ON qna.questionusageid = qa.uniqueid
                  JOIN {question_attempt_steps} qas ON qas.questionattemptid = qna.id
                   AND qas.sequencenumber = (SELECT MAX(qas2.sequencenumber)
                                               FROM {question_attempt_steps} qas2
                                              WHERE qas2.questionattemptid = qna.id)$question
                 WHERE $where AND qas.state IN ('" . implode("', '", self::graded_states()) . "')";
    }

    /**
     * SUM(CASE ...) expression.
     *
     * @param string[] $states Question states.
     * @param string $alias Column alias.
     * @return string
     */
    protected static function count(array $states, string $alias): string {
        return "SUM(CASE WHEN qas.state IN ('" . implode("', '", $states) . "') THEN 1 ELSE 0 END) AS $alias";
    }

    /**
     * Every state that counts as a graded question (descriptions and other ungraded items are left out).
     *
     * @return string[]
     */
    protected static function graded_states(): array {
        return array_merge(gaps_table::STATES_CORRECT, gaps_table::STATES_PARTIAL, gaps_table::STATES_INCORRECT,
            gaps_table::STATES_PENDING, gaps_table::STATES_NOTANSWERED);
    }

    /**
     * Questions and blanks per student, quiz position and question type.
     *
     * @param string $enrolledjoins JOIN clauses.
     * @param string $enrolledwhere WHERE condition.
     * @return string
     */
    public static function get_sql_positions(string $enrolledjoins, string $enrolledwhere): string {
        return "SELECT qa.userid, qna.slot, q.qtype,
                       " . self::count(self::graded_states(), 'numtotal') . ",
                       " . self::count(gaps_table::STATES_NOTANSWERED, 'numblank') . "
                " . self::from_where($enrolledjoins, $enrolledwhere, 1) . "
              GROUP BY qa.userid, qna.slot, q.qtype";
    }

    /**
     * Questions and blanks per attempt (to compare blanks with how long the attempt took).
     *
     * @param string $enrolledjoins JOIN clauses.
     * @param string $enrolledwhere WHERE condition.
     * @return string
     */
    public static function get_sql_attempts(string $enrolledjoins, string $enrolledwhere): string {
        return "SELECT qa.id, qa.userid, qa.timestart, qa.timefinish,
                       " . self::count(self::graded_states(), 'numtotal') . ",
                       " . self::count(gaps_table::STATES_NOTANSWERED, 'numblank') . "
                " . self::from_where($enrolledjoins, $enrolledwhere, 0) . "
              GROUP BY qa.id, qa.userid, qa.timestart, qa.timefinish";
    }

    /**
     * Times each question was drawn and left blank.
     *
     * @param string $enrolledjoins JOIN clauses.
     * @param string $enrolledwhere WHERE condition.
     * @return string
     */
    public static function get_sql_questions(string $enrolledjoins, string $enrolledwhere): string {
        return "SELECT qna.questionid, qbe.id AS entryid, qbe.idnumber, q.name, q.qtype,
                       " . self::count(self::graded_states(), 'numtotal') . ",
                       " . self::count(gaps_table::STATES_NOTANSWERED, 'numblank') . "
                " . self::from_where($enrolledjoins, $enrolledwhere, 2) . "
              GROUP BY qna.questionid, qbe.id, qbe.idnumber, q.name, q.qtype";
    }

    /**
     * Whole-number percentage, rounded to nearest.
     *
     * @param int $blank Blank questions.
     * @param int $total All questions.
     * @return int
     */
    public static function rate(int $blank, int $total): int {
        return $total > 0 ? intdiv(200 * $blank + $total, 2 * $total) : 0;
    }

    /**
     * Map each slot number to its position (1, 2, 3 ...) among the slots that were answered.
     *
     * @param \stdClass[] $rows Position rows.
     * @return int[] Position keyed by slot.
     */
    public static function slot_ranks(array $rows): array {
        $slots = [];
        foreach ($rows as $row) {
            $slots[(int) $row->slot] = true;
        }
        ksort($slots);
        $ranks = [];
        $rank = 0;
        foreach (array_keys($slots) as $slot) {
            $ranks[$slot] = ++$rank;
        }
        return $ranks;
    }

    /**
     * Totals by quiz position.
     *
     * @param \stdClass[] $rows Position rows.
     * @param int[] $ranks From slot_ranks().
     * @return array[] ['total' => int, 'blank' => int] keyed by position.
     */
    public static function by_position(array $rows, array $ranks): array {
        $result = [];
        foreach ($ranks as $rank) {
            $result[$rank] = ['total' => 0, 'blank' => 0];
        }
        foreach ($rows as $row) {
            $rank = $ranks[(int) $row->slot];
            $result[$rank]['total'] += (int) $row->numtotal;
            $result[$rank]['blank'] += (int) $row->numblank;
        }
        return $result;
    }

    /**
     * Totals by question type.
     *
     * @param \stdClass[] $rows Position rows.
     * @return array[] ['total' => int, 'blank' => int] keyed by question type.
     */
    public static function by_type(array $rows): array {
        $result = [];
        foreach ($rows as $row) {
            $result[$row->qtype] = $result[$row->qtype] ?? ['total' => 0, 'blank' => 0];
            $result[$row->qtype]['total'] += (int) $row->numtotal;
            $result[$row->qtype]['blank'] += (int) $row->numblank;
        }
        return $result;
    }

    /**
     * How many positions make up "the last third" (and the first third) of a quiz with this many positions.
     *
     * @param int $positions Number of positions.
     * @return int 0 when there are too few positions to talk about thirds.
     */
    public static function third(int $positions): int {
        return $positions >= 3 ? intdiv($positions, 3) : 0;
    }

    /**
     * Blanks in the last third of the quiz.
     *
     * @param array[] $positions From by_position().
     * @return int
     */
    public static function blanks_in_last_third(array $positions): int {
        $third = self::third(count($positions));
        $blank = 0;
        foreach ($positions as $rank => $counts) {
            if ($third > 0 && $rank > count($positions) - $third) {
                $blank += $counts['blank'];
            }
        }
        return $blank;
    }

    /**
     * Totals per student: questions, blanks, blanks by position and counts by question type.
     *
     * @param \stdClass[] $rows Position rows.
     * @param int[] $ranks From slot_ranks().
     * @return array[] Keyed by user id.
     */
    public static function by_student(array $rows, array $ranks): array {
        $result = [];
        foreach ($rows as $row) {
            $id = (int) $row->userid;
            $result[$id] = $result[$id] ?? ['total' => 0, 'blank' => 0, 'ranks' => [], 'types' => []];
            $result[$id]['total'] += (int) $row->numtotal;
            $result[$id]['blank'] += (int) $row->numblank;
            $rank = $ranks[(int) $row->slot];
            $result[$id]['ranks'][$rank] = ($result[$id]['ranks'][$rank] ?? 0) + (int) $row->numblank;
            $type = $result[$id]['types'][$row->qtype] ?? ['total' => 0, 'blank' => 0];
            $result[$id]['types'][$row->qtype] = ['total' => $type['total'] + (int) $row->numtotal,
                'blank' => $type['blank'] + (int) $row->numblank];
        }
        return $result;
    }

    /**
     * Where in the quiz a student's blanks are: "Mostly Q8-Q10", "Mostly Q1-Q3" or spread out.
     *
     * @param array $student Entry from by_student().
     * @param int $positions Number of positions in the quiz.
     * @return string
     */
    public static function position_label(array $student, int $positions): string {
        $third = self::third($positions);
        if ($student['blank'] > 0 && $third > 0) {
            $last = 0;
            $first = 0;
            foreach ($student['ranks'] as $rank => $blank) {
                if ($rank > $positions - $third) {
                    $last += $blank;
                } else if ($rank <= $third) {
                    $first += $blank;
                }
            }
            if ($last * 100 >= self::DOMINANT_PERCENT * $student['blank']) {
                return get_string('positionmostly', 'quiz_gaps', (object) ['from' => $positions - $third + 1, 'to' => $positions]);
            }
            if ($first * 100 >= self::DOMINANT_PERCENT * $student['blank']) {
                return get_string('positionmostly', 'quiz_gaps', (object) ['from' => 1, 'to' => $third]);
            }
        }
        return get_string('positionspread', 'quiz_gaps');
    }

    /**
     * The question type a student leaves blank most often, as "Short answer (3 of 5)". Only meaningful when the
     * student answered more than one type of question.
     *
     * @param array $student Entry from by_student().
     * @return string Empty when there is nothing to say.
     */
    public static function type_label(array $student): string {
        if (count($student['types']) < 2 || $student['blank'] === 0) {
            return '';
        }
        $best = null;
        $bestkey = null;
        foreach ($student['types'] as $type => $counts) {
            if ($counts['blank'] === 0) {
                continue;
            }
            $score = $counts['blank'] / $counts['total'];
            if ($best === null || $score > $best['score'] || ($score == $best['score'] && $counts['blank'] > $best['blank'])) {
                $best = $counts + ['score' => $score];
                $bestkey = $type;
            }
        }
        return get_string('typerate', 'quiz_gaps', (object) ['type' => breakdown::qtype_label((string) $bestkey),
            'blank' => $best['blank'], 'total' => $best['total']]);
    }

    /**
     * Attempts that left something blank, and how many of those were fast (under half the usual time for the quiz).
     *
     * @param \stdClass[] $attempts Attempt rows.
     * @param array $stats From pace::load_quiz_stats().
     * @return array ['withblanks' => int, 'fast' => int, 'fastbyuser' => int[] keyed by user id]
     */
    public static function fast_attempts(array $attempts, array $stats): array {
        $result = ['withblanks' => 0, 'fast' => 0, 'fastbyuser' => []];
        foreach ($attempts as $attempt) {
            if ((int) $attempt->numblank === 0) {
                continue;
            }
            $result['withblanks']++;
            $duration = max(0, (int) $attempt->timefinish - (int) $attempt->timestart);
            $baseline = pace::baseline((int) $stats['count'], $stats['median'], (int) $attempt->numtotal);
            if ($duration < pace::RUSH_FRACTION * $baseline) {
                $result['fast']++;
                $result['fastbyuser'][(int) $attempt->userid] = ($result['fastbyuser'][(int) $attempt->userid] ?? 0) + 1;
            }
        }
        return $result;
    }

    /**
     * Most frequently skipped questions. All versions of a question are counted together.
     *
     * @param \stdClass[] $rows Question rows.
     * @return array[] Highest % first: entryid, questionid (newest version), name, idnumber, qtype, total, blank, rate.
     */
    public static function by_question(array $rows): array {
        $entries = [];
        foreach ($rows as $row) {
            $id = (int) $row->entryid;
            if (!isset($entries[$id])) {
                $entries[$id] = ['entryid' => $id, 'questionid' => 0, 'name' => '', 'idnumber' => '', 'qtype' => '',
                    'total' => 0, 'blank' => 0];
            }
            $entries[$id]['total'] += (int) $row->numtotal;
            $entries[$id]['blank'] += (int) $row->numblank;
            if ((int) $row->questionid > $entries[$id]['questionid']) {
                $entries[$id]['questionid'] = (int) $row->questionid;
                $entries[$id]['name'] = (string) $row->name;
                $entries[$id]['idnumber'] = (string) $row->idnumber;
                $entries[$id]['qtype'] = (string) $row->qtype;
            }
        }
        $list = [];
        foreach ($entries as $entry) {
            if ($entry['total'] >= self::MIN_DRAWN && $entry['blank'] > 0) {
                $entry['rate'] = self::rate($entry['blank'], $entry['total']);
                $entry['exact'] = $entry['blank'] / $entry['total'];
                $list[] = $entry;
            }
        }
        usort($list, function ($a, $b) {
            return [$b['exact'], $b['blank'], $b['entryid']] <=> [$a['exact'], $a['blank'], $a['entryid']];
        });
        return array_slice($list, 0, self::QUESTION_LIMIT);
    }

    /**
     * The three plain statements at the top of the tab. They describe; they do not diagnose.
     *
     * @param array[] $positions From by_position().
     * @param array[] $types From by_type().
     * @param array $fast From fast_attempts().
     * @return string[]
     */
    public static function insights(array $positions, array $types, array $fast): array {
        $lines = [];
        $blanks = array_sum(array_column($positions, 'blank'));
        $third = self::third(count($positions));
        if ($blanks > 0 && $third > 0) {
            $count = count($positions);
            $lines[] = get_string('insightposition', 'quiz_gaps', (object) [
                'percent' => self::rate(self::blanks_in_last_third($positions), $blanks),
                'from' => $count - $third + 1, 'to' => $count, 'expected' => self::rate($third, $count)]);
        }
        if (count($types) >= 2) {
            $rates = [];
            foreach ($types as $type => $counts) {
                if ($counts['total'] > 0) {
                    $rates[$type] = $counts['blank'] / $counts['total'];
                }
            }
            arsort($rates);
            $high = array_key_first($rates);
            $low = array_key_last($rates);
            if ($high !== $low && $rates[$high] > $rates[$low]) {
                $lines[] = get_string('insighttype', 'quiz_gaps', (object) [
                    'high' => breakdown::qtype_label((string) $high), 'highpercent' => self::rate($types[$high]['blank'], $types[$high]['total']),
                    'hightotal' => $types[$high]['total'],
                    'low' => breakdown::qtype_label((string) $low), 'lowpercent' => self::rate($types[$low]['blank'], $types[$low]['total']),
                    'lowtotal' => $types[$low]['total']]);
            }
        }
        if ($fast['withblanks'] > 0) {
            $lines[] = get_string('insightfast', 'quiz_gaps', (object) ['fast' => $fast['fast'], 'total' => $fast['withblanks']]);
        }
        return $lines;
    }

    /**
     * Render the whole tab.
     *
     * @param \stdClass[] $positionrows Rows from get_sql_positions().
     * @param \stdClass[] $attemptrows Rows from get_sql_attempts().
     * @param \stdClass[] $questionrows Rows from get_sql_questions().
     * @param array $stats From pace::load_quiz_stats().
     * @return string HTML.
     */
    public static function render(array $positionrows, array $attemptrows, array $questionrows, array $stats): string {
        global $PAGE;

        $ranks = self::slot_ranks($positionrows);
        $positions = self::by_position($positionrows, $ranks);
        $types = self::by_type($positionrows);
        if (array_sum(array_column($positions, 'blank')) === 0) {
            return \html_writer::div(s(get_string('skippednone', 'quiz_gaps')), 'alert alert-success');
        }

        $fast = self::fast_attempts($attemptrows, $stats);
        $html = \html_writer::tag('p', s(get_string('skippedintro', 'quiz_gaps')), ['class' => 'text-muted']);

        $lines = '';
        foreach (self::insights($positions, $types, $fast) as $line) {
            $lines .= \html_writer::tag('li', s($line));
        }
        $html .= \html_writer::div(
            \html_writer::tag('h3', s(get_string('whatdatashows', 'quiz_gaps')), ['class' => 'h6']) .
            \html_writer::tag('ul', $lines, ['class' => 'mb-0']), 'alert alert-info gaps-insights');

        // Two rate charts.
        $positionnames = [];
        $positionrates = [];
        foreach ($positions as $rank => $counts) {
            $positionnames[] = get_string('positionlabel', 'quiz_gaps', $rank);
            $positionrates[] = $counts;
        }
        $typenames = [];
        $typerates = [];
        uasort($types, function ($a, $b) {
            return [$b['total']] <=> [$a['total']];
        });
        foreach ($types as $type => $counts) {
            $typenames[] = breakdown::qtype_label((string) $type);
            $typerates[] = $counts;
        }
        $sections = [
            ['id' => 'position', 'title' => get_string('byposition', 'quiz_gaps'), 'names' => $positionnames, 'counts' => $positionrates],
            ['id' => 'type', 'title' => get_string('bytypeskipped', 'quiz_gaps'), 'names' => $typenames, 'counts' => $typerates],
        ];
        $config = ['rates' => []];
        $columns = '';
        foreach ($sections as $section) {
            $bar = self::rate_config($section['id'], $section['names'], $section['counts']);
            $config['rates'][] = $bar;
            $height = max(12, 4 + 2 * count($section['names']));
            $columns .= \html_writer::tag('div',
                \html_writer::tag('h3', s($section['title']), ['class' => 'h6 gaps-chart-title']) .
                \html_writer::tag('div',
                    \html_writer::tag('canvas', '', ['id' => $bar['canvasid'], 'role' => 'img',
                        'aria-label' => get_string('ratealt', 'quiz_gaps', $section['title'])]),
                    ['class' => 'gaps-chart-box', 'style' => 'height: ' . $height . 'rem;']) .
                charts::details(self::rate_table($section['title'], $section['names'], $section['counts'])),
                ['class' => 'col-lg-6 mb-4']);
        }
        $PAGE->requires->js_call_amd('quiz_gaps/charts', 'init', [$config]);
        $html .= \html_writer::tag('div', \html_writer::tag('div', $columns, ['class' => 'row']), ['class' => 'gaps-charts']);

        $html .= self::questions_table($questionrows);
        $html .= self::students_table($positionrows, $ranks, $positions, $fast);
        return $html;
    }

    /**
     * Chart data for one "% left blank" bar chart.
     *
     * @param string $id Id part.
     * @param string[] $names Category names.
     * @param array[] $counts total/blank per category, in the same order.
     * @return array
     */
    protected static function rate_config(string $id, array $names, array $counts): array {
        $config = ['canvasid' => 'gaps-rate-' . $id . '-' . uniqid(), 'names' => $names, 'values' => [], 'tips' => [],
            'axislabel' => get_string('blankrateaxis', 'quiz_gaps'), 'color' => bands::COLOR_NOTANSWERED];
        foreach ($counts as $count) {
            $percent = self::rate($count['blank'], $count['total']);
            $config['values'][] = $percent;
            $config['tips'][] = get_string('ratetip', 'quiz_gaps',
                (object) ['blank' => $count['blank'], 'total' => $count['total'], 'percent' => $percent]);
        }
        return $config;
    }

    /**
     * Data table behind a rate chart.
     *
     * @param string $title Caption.
     * @param string[] $names Category names.
     * @param array[] $counts total/blank per category.
     * @return string
     */
    protected static function rate_table(string $title, array $names, array $counts): string {
        $right = 'text-right text-end';
        $head = \html_writer::tag('th', '', ['scope' => 'col']) .
            \html_writer::tag('th', s(get_string('totalquestionscol', 'quiz_gaps')), ['scope' => 'col', 'class' => $right]) .
            \html_writer::tag('th', s(get_string('colblank', 'quiz_gaps')), ['scope' => 'col', 'class' => $right]) .
            \html_writer::tag('th', s(get_string('blankrateaxis', 'quiz_gaps')), ['scope' => 'col', 'class' => $right]);
        $rows = '';
        foreach ($names as $i => $name) {
            $rows .= \html_writer::tag('tr',
                \html_writer::tag('th', s($name), ['scope' => 'row']) .
                \html_writer::tag('td', (string) $counts[$i]['total'], ['class' => $right]) .
                \html_writer::tag('td', (string) $counts[$i]['blank'], ['class' => $right]) .
                \html_writer::tag('td', self::rate($counts[$i]['blank'], $counts[$i]['total']) . '%', ['class' => $right]));
        }
        return \html_writer::tag('table',
            \html_writer::tag('caption', s($title), ['class' => 'accesshide']) .
            \html_writer::tag('thead', \html_writer::tag('tr', $head)) . \html_writer::tag('tbody', $rows),
            ['class' => 'table table-sm generaltable gaps-chart-table']);
    }

    /**
     * Table of the most frequently skipped questions.
     *
     * @param \stdClass[] $questionrows Rows from get_sql_questions().
     * @return string
     */
    protected static function questions_table(array $questionrows): string {
        $list = self::by_question($questionrows);
        $heading = \html_writer::tag('h3', s(get_string('mostskipped', 'quiz_gaps')), ['class' => 'h5 mt-3']);
        if (!$list) {
            return $heading . \html_writer::tag('p', s(get_string('mostskippednone', 'quiz_gaps', self::MIN_DRAWN)), ['class' => 'text-muted']);
        }
        $tags = breakdown::load_tags(array_column($list, 'questionid'));
        $right = 'text-right text-end';
        $head = '';
        foreach ([['colquestion', ''], ['colqtype', ''], ['collevel', ''], ['coldrawn', $right], ['colblank', $right],
                ['colpercentskipped', $right]] as [$string, $class]) {
            $head .= \html_writer::tag('th', s(get_string($string, 'quiz_gaps')), ['scope' => 'col', 'class' => $class]);
        }
        $rows = '';
        foreach ($list as $entry) {
            $level = breakdown::level_of($tags[$entry['questionid']] ?? []);
            $name = s($entry['name']) . ($entry['idnumber'] !== '' ?
                \html_writer::tag('div', s($entry['idnumber']), ['class' => 'small text-muted']) : '');
            $rows .= \html_writer::tag('tr',
                \html_writer::tag('td', $name) .
                \html_writer::tag('td', s(breakdown::qtype_label($entry['qtype']))) .
                \html_writer::tag('td', $level ? s(get_string('level' . $level, 'quiz_gaps')) : '–') .
                \html_writer::tag('td', (string) $entry['total'], ['class' => $right]) .
                \html_writer::tag('td', (string) $entry['blank'], ['class' => $right . ' gaps-notanswered']) .
                \html_writer::tag('td', $entry['rate'] . '%', ['class' => $right . ' font-weight-bold fw-bold']));
        }
        return $heading .
            \html_writer::tag('table',
                \html_writer::tag('caption', s(get_string('mostskipped', 'quiz_gaps')), ['class' => 'accesshide']) .
                \html_writer::tag('thead', \html_writer::tag('tr', $head)) . \html_writer::tag('tbody', $rows),
                ['class' => 'table table-sm generaltable gaps-skipped-table']) .
            \html_writer::tag('p', s(get_string('mostskippednote', 'quiz_gaps',
                (object) ['min' => self::MIN_DRAWN, 'limit' => self::QUESTION_LIMIT])), ['class' => 'text-muted small']);
    }

    /**
     * Table of students with blank questions, highest % first.
     *
     * @param \stdClass[] $positionrows Position rows.
     * @param int[] $ranks Slot ranks.
     * @param array[] $positions By-position totals (for the number of positions).
     * @param array $fast From fast_attempts().
     * @return string
     */
    protected static function students_table(array $positionrows, array $ranks, array $positions, array $fast): string {
        global $DB;
        $students = self::by_student($positionrows, $ranks);
        $students = array_filter($students, function ($student) {
            return $student['blank'] > 0;
        });
        $heading = \html_writer::tag('h3', s(get_string('studentskipped', 'quiz_gaps')), ['class' => 'h5 mt-3']);
        uasort($students, function ($a, $b) {
            return [$b['blank'] / $b['total'], $b['blank']] <=> [$a['blank'] / $a['total'], $a['blank']];
        });
        $hidden = max(0, count($students) - self::STUDENT_LIMIT);
        $students = array_slice($students, 0, self::STUDENT_LIMIT, true);
        if (!$students) {
            return '';
        }
        $fields = implode(', ', array_merge(['id'], \core_user\fields::get_name_fields()));
        $users = $DB->get_records_list('user', 'id', array_keys($students), '', $fields);

        $right = 'text-right text-end';
        $head = '';
        foreach ([['colstudent', ''], ['totalquestionscol', $right], ['colunanswered', $right], ['colpercentunanswered', $right],
                ['colskippedat', ''], ['colhighesttype', ''], ['colfast', $right]] as [$string, $class]) {
            $head .= \html_writer::tag('th', s(get_string($string, 'quiz_gaps')), ['scope' => 'col', 'class' => $class]);
        }
        $rows = '';
        foreach ($students as $id => $student) {
            $percent = self::rate($student['blank'], $student['total']);
            $badge = (string) $percent . '%';
            if ($percent >= self::WARN_PERCENT) {
                $high = $percent >= self::HIGH_PERCENT;
                $badge = \html_writer::tag('span', $badge, ['class' => 'badge gaps-badge ' . ($high ? 'gaps-badge-high' : 'gaps-badge-warn'),
                    'style' => $high ? 'background-color: ' . bands::COLOR_INCORRECT . '; color: #fff;' :
                        'background-color: ' . bands::COLOR_PARTIAL . '; color: #212529;']);
            }
            $rows .= \html_writer::tag('tr',
                \html_writer::tag('td', isset($users[$id]) ? s(fullname($users[$id])) : '') .
                \html_writer::tag('td', (string) $student['total'], ['class' => $right]) .
                \html_writer::tag('td', (string) $student['blank'], ['class' => $right . ' gaps-notanswered']) .
                \html_writer::tag('td', $badge, ['class' => $right]) .
                \html_writer::tag('td', s(self::position_label($student, count($positions)))) .
                \html_writer::tag('td', s(self::type_label($student) ?: '–')) .
                \html_writer::tag('td', (string) ($fast['fastbyuser'][$id] ?? 0), ['class' => $right]));
        }
        return $heading .
            \html_writer::tag('table',
                \html_writer::tag('caption', s(get_string('studentskipped', 'quiz_gaps')), ['class' => 'accesshide']) .
                \html_writer::tag('thead', \html_writer::tag('tr', $head)) . \html_writer::tag('tbody', $rows),
                ['class' => 'table table-sm generaltable gaps-skipped-table']) .
            \html_writer::tag('p', s(get_string('studentsnote', 'quiz_gaps',
                (object) ['warn' => self::WARN_PERCENT, 'high' => self::HIGH_PERCENT, 'hidden' => $hidden])) .
                ($hidden ? ' ' . s(get_string('studentsmore', 'quiz_gaps', $hidden)) : ''), ['class' => 'text-muted small']);
    }
}
