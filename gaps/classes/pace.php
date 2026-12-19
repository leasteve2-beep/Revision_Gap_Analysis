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
 * Time taken by attempts, and the "possible rushed attempt" and "quick retry" flags.
 *
 * Time taken is wall-clock time from the attempt starting to it being submitted. Moodle does not record active time, so
 * an idle tab inflates it. That is why the usual time is the MEDIAN of all submitted attempts on the quiz, which a few
 * very long attempts cannot drag upwards.
 *
 * @package   quiz_gaps
 * @copyright 2026 Revize 365
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quiz_gaps;

defined('MOODLE_INTERNAL') || die();

/**
 * Pace calculations. The thresholds are constants for now; a school setting is a possible later step.
 */
class pace {
    /** @var int Submitted attempts a quiz needs before its own median is trusted as the usual time. */
    const MIN_ATTEMPTS = 5;
    /** @var int Seconds per question used as the usual time until the quiz has MIN_ATTEMPTS attempts. */
    const FALLBACK_SECONDS_PER_QUESTION = 10;
    /** @var float An attempt faster than this fraction of the usual time counts as fast. */
    const RUSH_FRACTION = 0.5;
    /** @var int Fast is only "rushed" when competency is below this percentage (the same 40 as the red band). */
    const RUSH_BELOW_PERCENT = 40;
    /** @var int A new attempt started this many seconds or fewer after the previous one finished is a quick retry. */
    const RETRY_SECONDS = 30;

    /**
     * Median of a list of numbers.
     *
     * @param int[] $values Values (any order).
     * @return float|null Null for an empty list.
     */
    public static function median(array $values): ?float {
        $count = count($values);
        if ($count === 0) {
            return null;
        }
        sort($values);
        $middle = intdiv($count, 2);
        return $count % 2 ? (float) $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;
    }

    /**
     * The usual time (seconds) for an attempt on this quiz.
     *
     * @param int $attempts Submitted attempts on the quiz (all students).
     * @param float|null $median Median time of those attempts.
     * @param int $questions Questions in the attempt being judged (used only for the early fallback).
     * @return float
     */
    public static function baseline(int $attempts, ?float $median, int $questions): float {
        if ($attempts >= self::MIN_ATTEMPTS && $median !== null) {
            return $median;
        }
        return (float) ($questions * self::FALLBACK_SECONDS_PER_QUESTION);
    }

    /**
     * Fast AND failing: finished in under half the usual time with a competency below 40%.
     *
     * A fast, accurate attempt is fluency, not rushing, so speed alone never flags an attempt.
     *
     * @param int $duration Seconds taken.
     * @param float $baseline Usual time in seconds.
     * @param int|null $competency Competency of the attempt (whole percent), null when it had no questions.
     * @return bool
     */
    public static function is_rushed(int $duration, float $baseline, ?int $competency): bool {
        return $competency !== null && $competency < self::RUSH_BELOW_PERCENT
            && $duration < self::RUSH_FRACTION * $baseline;
    }

    /**
     * A new attempt started within RETRY_SECONDS of finishing a previous attempt that scored below 40%.
     *
     * @param int|null $previousfinish When the previous attempt was submitted, null if there is none.
     * @param int|null $previouscompetency Competency of the previous attempt.
     * @param int $start When this attempt started.
     * @return bool
     */
    public static function is_quick_retry(?int $previousfinish, ?int $previouscompetency, int $start): bool {
        return $previousfinish !== null && $previouscompetency !== null
            && $previouscompetency < self::RUSH_BELOW_PERCENT
            && $start - $previousfinish <= self::RETRY_SECONDS;
    }

    /**
     * Readable time: 45s, 4m 05s, 1h 05m.
     *
     * @param int|null $seconds Seconds, or null when unknown.
     * @return string
     */
    public static function format_duration(?int $seconds): string {
        if ($seconds === null) {
            return '–';
        }
        $seconds = max(0, $seconds);
        if ($seconds < 60) {
            return get_string('durationsec', 'quiz_gaps', $seconds);
        }
        if ($seconds < 3600) {
            return get_string('durationminsec', 'quiz_gaps',
                (object) ['m' => intdiv($seconds, 60), 's' => sprintf('%02d', $seconds % 60)]);
        }
        return get_string('durationhourmin', 'quiz_gaps',
            (object) ['h' => intdiv($seconds, 3600), 'm' => sprintf('%02d', intdiv($seconds % 3600, 60))]);
    }

    /**
     * Number of submitted attempts on the quiz and their median time, for all students (not just the selected group),
     * so a flag does not change when the group filter does.
     *
     * @param int $quizid Quiz id.
     * @return array ['count' => int, 'median' => float|null]
     */
    public static function load_quiz_stats(int $quizid): array {
        global $DB;
        $durations = $DB->get_fieldset_sql(
            "SELECT qa.timefinish - qa.timestart
               FROM {quiz_attempts} qa
              WHERE qa.quiz = :gapsquiz AND qa.state = :gapsfinished AND qa.preview = 0 AND qa.timefinish >= qa.timestart",
            ['gapsquiz' => $quizid, 'gapsfinished' => \mod_quiz\quiz_attempt::FINISHED]);
        $durations = array_map('intval', $durations);
        return ['count' => count($durations), 'median' => self::median($durations)];
    }
}
