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
 * Language strings for the Knowledge gaps quiz report.
 *
 * @package   quiz_gaps
 * @copyright 2026 Revize 365
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allstudentsshown'] = 'All students shown';
$string['attemptno'] = 'Attempt';
$string['attemptserror'] = 'The attempts could not be loaded.';
$string['attemptsfor'] = 'Submitted attempts of {$a}, latest first';
$string['attemptslimit'] = 'Showing the latest {$a->shown} of {$a->total} submitted attempts.';
$string['attemptsloading'] = 'Loading attempts…';
$string['awaitingmarking'] = 'Awaiting marking';
$string['chartnote'] = 'Every percentage in the charts, the table and the attempt break-outs is a share of all questions. A question that was not answered counts as incorrect, because it shows a gap in knowledge.';
$string['chartnote_notanswered'] = 'Not answered questions included in Incorrect: {$a->questions} across {$a->students} students.';
$string['chartoverall'] = 'All questions, all students shown';
$string['chartstudents'] = 'Question outcomes by student';
$string['columnalt'] = 'Stacked column chart showing, for each student, the share of all questions that were correct, partially correct and incorrect (including not answered). Open the chart data below for the exact figures.';
$string['competency'] = 'Competency';
$string['correct'] = 'Correct';
$string['footnote'] = 'Only submitted (finished) attempts are counted. In-progress and abandoned attempts, preview attempts and ungraded items such as descriptions are ignored. "Questions answered" is correct + partially correct + incorrect{$a}. Competency is correct answers as a percentage of ALL questions: a question that was not answered counts as incorrect, and partially correct answers do not count as correct. Percentages are whole numbers worked out so that correct + partially correct + incorrect (including not answered) always total 100, in the table, the break-outs and the charts. Click the number of submitted attempts to see the attempts of that student, latest first (up to 10 are shown). Students with no submitted attempts are listed with zeros. The charts and the export cover all students in the selected group, regardless of the name filter or page.';
$string['footnote_pending'] = ' + awaiting marking';
$string['gaps'] = 'Knowledge gaps';
$string['groups'] = 'Group(s)';
$string['incorrect'] = 'Incorrect';
$string['legendheading'] = 'Competency:';
$string['noattempts'] = 'No attempts';
$string['noattemptsfound'] = 'No submitted attempts.';
$string['nochartdata'] = 'No questions have been attempted yet, so there is nothing to chart.';
$string['nocompetency'] = 'No questions attempted yet';
$string['nodata'] = 'No data';
$string['noquestions'] = 'No questions';
$string['nosubmittedattempts'] = 'No submitted attempts';
$string['notanswered'] = 'Not answered';
$string['notansweredincluded'] = 'Not answered (counted as incorrect)';
$string['notansweredtip'] = 'Includes not answered: {$a}';
$string['outcome'] = 'Outcome';
$string['partiallycorrect'] = 'Partially correct';
$string['percentofquestions'] = '% of all questions';
$string['piealt'] = 'Pie chart of all questions, by outcome. {$a}';
$string['pluginname'] = 'Knowledge gaps';
$string['privacy:metadata'] = 'The Knowledge gaps report does not store any personal data. It reads existing quiz attempt data.';
$string['questionsanswered'] = 'Questions answered';
$string['questionspercent'] = 'Questions (% of all)';
$string['quizattempts'] = 'Submitted attempts';
$string['showattempts'] = 'Show or hide the submitted attempts of {$a}';
$string['showchartdata'] = 'Show chart data';
$string['student'] = 'Student';
$string['submitted'] = 'Submitted';
$string['toomanyhint'] = 'Choose a group of {$a} students or fewer to see this chart.';
$string['toomanyresults'] = 'There are too many results to display';
$string['totalquestions'] = 'Total questions';
$string['totalquestionscol'] = 'Questions';
