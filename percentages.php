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
 * Whole-number percentages that always add up to 100.
 *
 * @package   quiz_gaps
 * @copyright 2026 Revize 365
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quiz_gaps;

defined('MOODLE_INTERNAL') || die();

/**
 * One definition of "percent" for the whole report: the share of ALL QUESTIONS, where a question that was not
 * answered counts as incorrect (it shows a gap in the student's knowledge).
 *
 * Rounding each part to the nearest whole number can total 99 or 101 (three equal parts give 33 + 33 + 33).
 * The largest remainder method rounds every part down, then gives the missing points to the parts with the
 * biggest fractions, so the parts always total exactly 100. It uses whole-number arithmetic, so ties are exact.
 *
 * The competency column in the table uses the "correct" value from the same calculation (see competency()), so the
 * table, the break-out table, the pie chart and the column chart can never disagree for a student.
 */
class percentages {
    /**
     * When two parts have exactly the same fraction, the extra point goes to the first of these that is present.
     * "Correct" is last on purpose: a tie must never flatter a student.
     */
    const TIE_PRIORITY = ['incorrect', 'partial', 'pending', 'correct'];

    /**
     * Split counts into whole-number percentages that total 100.
     *
     * @param int[] $counts Counts keyed by outcome (for example correct, partial, incorrect, pending).
     * @return int[] Percentages with the same keys. All zero when there are no counts.
     */
    public static function split(array $counts): array {
        $total = (int) array_sum($counts);
        $result = array_fill_keys(array_keys($counts), 0);
        if ($total <= 0) {
            return $result;
        }

        $remainders = [];
        $assigned = 0;
        foreach ($counts as $key => $count) {
            $exact = 100 * (int) $count;
            $result[$key] = intdiv($exact, $total);
            $remainders[$key] = $exact % $total;
            $assigned += $result[$key];
        }

        $keys = array_keys($counts);
        usort($keys, function ($a, $b) use ($remainders) {
            if ($remainders[$a] !== $remainders[$b]) {
                return $remainders[$b] <=> $remainders[$a];
            }
            return self::tie_rank($a) <=> self::tie_rank($b);
        });

        $extra = 100 - $assigned;
        foreach ($keys as $key) {
            if ($extra <= 0) {
                break;
            }
            if ($remainders[$key] > 0) {
                $result[$key]++;
                $extra--;
            }
        }
        return $result;
    }

    /**
     * Competency: whole-number percentage of ALL questions that were answered correctly.
     *
     * Questions that were not answered count as incorrect, and answers awaiting marking count as not (yet) correct.
     * Uses the same largest remainder rounding as the charts, so it always equals the chart's "Correct" figure.
     *
     * @param int $correct Correct questions.
     * @param int $partial Partially correct questions.
     * @param int $incorrect Incorrect questions.
     * @param int $pending Questions awaiting marking.
     * @param int $notanswered Questions not answered.
     * @return int|null Percentage 0-100, or null when there were no questions at all.
     */
    public static function competency(int $correct, int $partial, int $incorrect, int $pending, int $notanswered): ?int {
        if ($correct + $partial + $incorrect + $pending + $notanswered <= 0) {
            return null;
        }
        $split = self::split([
            'correct' => $correct,
            'partial' => $partial,
            'incorrect' => $incorrect + $notanswered,
            'pending' => $pending,
        ]);
        return $split['correct'];
    }

    /**
     * Position of an outcome in the tie order; unknown outcomes go before "correct".
     *
     * @param string $key Outcome key.
     * @return int
     */
    protected static function tie_rank(string $key): int {
        $position = array_search($key, self::TIE_PRIORITY, true);
        return $position === false ? count(self::TIE_PRIORITY) - 1 : $position;
    }

    /**
     * The text used everywhere for a count and its percentage, e.g. "11 (29%)".
     *
     * @param int $count Number of questions.
     * @param int $percent Whole-number percentage.
     * @return string
     */
    public static function format(int $count, int $percent): string {
        return $count . ' (' . $percent . '%)';
    }
}
