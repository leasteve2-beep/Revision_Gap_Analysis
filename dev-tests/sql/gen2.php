<?php
namespace quiz_gaps { class gaps_table {
 const STATES_CORRECT=['gradedright','mangrright']; const STATES_PARTIAL=['gradedpartial','mangrpartial'];
 const STATES_INCORRECT=['gradedwrong','mangrwrong']; const STATES_PENDING=['needsgrading']; const STATES_NOTANSWERED=['gaveup','mangaveup']; } }
namespace { define('MOODLE_INTERNAL', true); require '/home/claude/build/gaps/classes/breakdown.php';
$sql = \quiz_gaps\breakdown::get_sql('JOIN (SELECT id FROM user WHERE id IN (7,8)) ej ON ej.id = u.id', 'u.deleted = 0');
echo str_replace(['{user}','{quiz_attempts}','{question_attempts}','{question_attempt_steps}','{question}'],['user','quiz_attempts','question_attempts','question_attempt_steps','question'], $sql); }
