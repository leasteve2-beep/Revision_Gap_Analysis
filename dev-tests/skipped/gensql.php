<?php
namespace mod_quiz { class quiz_attempt { const FINISHED = 'finished'; } }
namespace quiz_gaps { class gaps_table {
 const STATES_CORRECT=['gradedright','mangrright']; const STATES_PARTIAL=['gradedpartial','mangrpartial'];
 const STATES_INCORRECT=['gradedwrong','mangrwrong']; const STATES_PENDING=['needsgrading']; const STATES_NOTANSWERED=['gaveup','mangaveup']; } }
namespace { define('MOODLE_INTERNAL', true);
foreach (['bands','percentages','charts','breakdown','pace','skipped'] as $f) {}
require '/home/claude/build/gaps/classes/skipped.php';
$j = 'JOIN (SELECT id FROM user WHERE id IN (7,8,9)) ej ON ej.id = u.id';
$r = ['{user}'=>'user','{quiz_attempts}'=>'quiz_attempts','{question_attempts}'=>'question_attempts','{question_attempt_steps}'=>'question_attempt_steps','{question}'=>'question','{question_versions}'=>'question_versions','{question_bank_entries}'=>'question_bank_entries'];
foreach (['positions','attempts','questions'] as $n) { $m = 'get_sql_'.$n; file_put_contents(__DIR__."/$n.sql", strtr(\quiz_gaps\skipped::$m($j, 'u.deleted = 0'), $r)); }
echo "ok\n"; }
