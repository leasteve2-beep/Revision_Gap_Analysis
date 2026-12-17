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
 * Colours and competency bands for the Knowledge gaps report.
 *
 * @package   quiz_gaps
 * @copyright 2026 Revize 365
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quiz_gaps;

defined('MOODLE_INTERNAL') || die();

/**
 * Single place for the colours and RAG boundaries, so they are easy to change (and later make configurable).
 */
class bands {
    /** @var string Colour for correct answers. */
    const COLOR_CORRECT = '#228b22';
    /** @var string Colour for partially correct answers. */
    const COLOR_PARTIAL = '#ffdead';
    /** @var string Colour for incorrect answers. */
    const COLOR_INCORRECT = '#b22222';
    /** @var string Colour for questions not answered. */
    const COLOR_NOTANSWERED = '#696969';
    /** @var string Colour for answers awaiting marking. */
    const COLOR_PENDING = '#3a6ea5';
    /** @var string Softer green, used for the 60-79% band (half-strength forest green). */
    const COLOR_SECURE = '#91c591';

    /** @var int[] Lower bounds of the bands above the lowest one. A whole-number percentage on a boundary is in the higher band. */
    const BOUNDARIES = [40, 60, 80];

    /**
     * Band colour for a competency percentage.
     *
     * Four bands from three boundaries: below 40 red, 40-59 amber, 60-79 soft green, 80+ green.
     * The percentage is rounded to a whole number first, so the colour always agrees with the number shown.
     *
     * @param int|float $percentage 0-100.
     * @return string Hex colour.
     */
    public static function color_for(float $percentage): string {
        $pct = (int) round($percentage);
        if ($pct < self::BOUNDARIES[0]) {
            return self::COLOR_INCORRECT;
        }
        if ($pct < self::BOUNDARIES[1]) {
            return self::COLOR_PARTIAL;
        }
        if ($pct < self::BOUNDARIES[2]) {
            return self::COLOR_SECURE;
        }
        return self::COLOR_CORRECT;
    }

    /**
     * Legend entries, in ascending order.
     *
     * @return array[] Each ['color' => hex, 'label' => text].
     */
    public static function get_legend(): array {
        [$a, $b, $c] = self::BOUNDARIES;
        return [
            ['color' => self::COLOR_INCORRECT, 'label' => '0–' . ($a - 1) . '%'],
            ['color' => self::COLOR_PARTIAL, 'label' => $a . '–' . ($b - 1) . '%'],
            ['color' => self::COLOR_SECURE, 'label' => $b . '–' . ($c - 1) . '%'],
            ['color' => self::COLOR_CORRECT, 'label' => $c . '–100%'],
        ];
    }
}
