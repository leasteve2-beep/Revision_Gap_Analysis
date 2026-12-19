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
$string['baralt'] = '{$a}: horizontal stacked bar chart of the share of questions that were correct, partially correct and incorrect (including not answered). Open the chart data below for the exact figures.';
$string['blankrateaxis'] = '% left blank';
$string['breakdownnote'] = 'These two charts cover every question answered by all students shown, across all their submitted attempts. A question\'s level comes from its Level 1, Level 2 or Level 3 tag; a question with no level tag, or with conflicting level tags, is shown as "No level tag". Not answered counts as incorrect, as everywhere else in this report.';
$string['bylevel'] = 'Question outcomes by level';
$string['byposition'] = 'Questions left blank, by position in the quiz';
$string['bytype'] = 'Question outcomes by question type';
$string['bytypeskipped'] = 'Questions left blank, by question type';
$string['chartnote'] = 'Every percentage in the charts, the table and the attempt break-outs is a share of all questions. A question that was not answered counts as incorrect, because it shows a gap in knowledge.';
$string['chartnote_notanswered'] = 'Not answered questions included in Incorrect: {$a->questions} across {$a->students} students.';
$string['chartoverall'] = 'All questions, all students shown';
$string['chartstudents'] = 'Question outcomes by student';
$string['colblank'] = 'Times left blank';
$string['coldrawn'] = 'Times drawn';
$string['colfast'] = 'Fast attempts with blanks';
$string['colhighesttype'] = 'Highest blank rate';
$string['collevel'] = 'Level';
$string['colpercentskipped'] = '% skipped';
$string['colpercentunanswered'] = '% unanswered';
$string['colqtype'] = 'Question type';
$string['colquestion'] = 'Question';
$string['colskippedat'] = 'Mostly skipped at';
$string['colstudent'] = 'Student';
$string['columnalt'] = 'Stacked column chart showing, for each student, the share of all questions that were correct, partially correct and incorrect (including not answered). Open the chart data below for the exact figures.';
$string['colunanswered'] = 'Unanswered';
$string['competency'] = 'Competency';
$string['correct'] = 'Correct';
$string['durationhourmin'] = '{$a->h}h {$a->m}m';
$string['durationminsec'] = '{$a->m}m {$a->s}s';
$string['durationsec'] = '{$a}s';
$string['footnote'] = 'Only submitted (finished) attempts are counted. In-progress and abandoned attempts, preview attempts and ungraded items such as descriptions are ignored. "Questions answered" is correct + partially correct + incorrect{$a}. Competency is correct answers as a percentage of ALL questions: a question that was not answered counts as incorrect, and partially correct answers do not count as correct. Percentages are whole numbers worked out so that correct + partially correct + incorrect (including not answered) always total 100, in the table, the break-outs and the charts. Click the number of submitted attempts to see the attempts of that student, latest first (up to 10 are shown). Students with no submitted attempts are listed with zeros. The charts and the export cover all students in the selected group, regardless of the name filter or page. Under the competency bar, Quickest and Latest are the time taken (from starting to submitting) by the fastest attempt and by the most recent attempt; the export gives both in seconds.';
$string['footnote_pending'] = ' + awaiting marking';
$string['gaps'] = 'Knowledge gaps';
$string['groups'] = 'Group(s)';
$string['incorrect'] = 'Incorrect';
$string['insightfast'] = '{$a->fast} of {$a->total} attempts with blank questions were fast (under half the usual time for this quiz).';
$string['insightposition'] = '{$a->percent}% of the questions left blank are in the last third of the quiz (Q{$a->from} to Q{$a->to}); an even spread would be about {$a->expected}%.';
$string['insighttype'] = '{$a->high} questions are left blank most often ({$a->highpercent}% of {$a->hightotal}); {$a->low} questions least often ({$a->lowpercent}% of {$a->lowtotal}).';
$string['latest'] = 'Latest:';
$string['latestseconds'] = 'Latest attempt (seconds)';
$string['legendheading'] = 'Competency:';
$string['level1'] = 'Level 1';
$string['level2'] = 'Level 2';
$string['level3'] = 'Level 3';
$string['mostskipped'] = 'Most frequently skipped questions';
$string['mostskippednone'] = 'No question has been left blank, having been drawn at least {$a} times.';
$string['mostskippednote'] = 'Questions drawn at least {$a->min} times, highest percentage blank first (top {$a->limit}). All versions of a question are counted together.';
$string['noattempts'] = 'No attempts';
$string['noattemptsfound'] = 'No submitted attempts.';
$string['nochartdata'] = 'No questions have been attempted yet, so there is nothing to chart.';
$string['nocompetency'] = 'No questions attempted yet';
$string['nodata'] = 'No data';
$string['nolevel'] = 'No level tag';
$string['nolevelhint'] = 'None of the questions answered carry a Level 1, Level 2 or Level 3 tag, so they are all shown as "No level tag".';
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
$string['positionlabel'] = 'Q{$a}';
$string['positionmostly'] = 'Mostly Q{$a->from} to Q{$a->to}';
$string['positionspread'] = 'Spread across the quiz';
$string['privacy:metadata'] = 'The Knowledge gaps report does not store any personal data. It reads existing quiz attempt data.';
$string['questionsanswered'] = 'Questions answered';
$string['questionsinbar'] = '{$a->name}: {$a->total} questions';
$string['questionspercent'] = 'Questions (% of all)';
$string['quickest'] = 'Quickest:';
$string['quickestseconds'] = 'Quickest attempt (seconds)';
$string['quizattempts'] = 'Submitted attempts';
$string['ratealt'] = '{$a}: horizontal bar chart of the percentage of questions left blank. Open the chart data below for the exact figures.';
$string['ratetip'] = '{$a->blank} of {$a->total} left blank ({$a->percent}%)';
$string['retrytip'] = 'Quick retry: started within {$a->seconds} seconds of the previous attempt, which scored below {$a->percent}%.';
$string['rushedtip'] = 'Possible rushed attempt: finished in under {$a->time}% of the usual time for this quiz with a competency below {$a->percent}%.';
$string['showattempts'] = 'Show or hide the submitted attempts of {$a}';
$string['showchartdata'] = 'Show chart data';
$string['skippedintro'] = 'A question left blank counts as incorrect. These charts and tables look for patterns that may explain why questions are left blank. A pattern is a prompt to ask the students, not proof of the cause.';
$string['skippednone'] = 'No questions were left unanswered by the students shown.';
$string['student'] = 'Student';
$string['studentskipped'] = 'Students and blank questions';
$string['studentsmore'] = '{$a} more students with blank questions are not listed.';
$string['studentsnote'] = 'Students with blank questions, highest percentage first. The percentage has an amber badge from {$a->warn}% and a red badge from {$a->high}%. "Mostly skipped at" needs 70% of a student\'s blanks in the first or last third of the quiz. "Fast attempts" took under half the usual time for the quiz.';
$string['submitted'] = 'Submitted';
$string['tabanswered'] = 'Answered questions';
$string['tabskipped'] = 'Skipped questions';
$string['timenote'] = 'Time taken is from starting to submitting, so a tab left open makes it longer.';
$string['timetaken'] = 'Time taken';
$string['toomanyhint'] = 'Choose a group of {$a} students or fewer to see this chart.';
$string['toomanyresults'] = 'There are too many results to display';
$string['totalquestions'] = 'Total questions';
$string['totalquestionscol'] = 'Questions';
$string['typerate'] = '{$a->type} ({$a->blank} of {$a->total})';
$string['usualfallback'] = 'Usual time for this quiz: {$a->seconds} seconds per question, until {$a->min} attempts have been submitted ({$a->count} so far).';
$string['usualmedian'] = 'Usual time for this quiz: {$a->time} (the median of {$a->count} submitted attempts).';
$string['whatdatashows'] = 'What the data shows';
