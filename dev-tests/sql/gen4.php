<?php
namespace mod_quiz { class quiz_attempt { const FINISHED = 'finished'; } }
namespace quiz_gaps { class gaps_table {
 const STATES_CORRECT=['gradedright','mangrright']; const STATES_PARTIAL=['gradedpartial','mangrpartial'];
 const STATES_INCORRECT=['gradedwrong','mangrwrong']; const STATES_PENDING=['needsgrading']; const STATES_NOTANSWERED=['gaveup','mangaveup']; } }
namespace { define('MOODLE_INTERNAL', true); require '/home/claude/build/gaps/classes/attempts.php';
echo str_replace(['{quiz_attempts}','{question_attempts}','{question_attempt_steps}'],['quiz_attempts','question_attempts','question_attempt_steps'], \quiz_gaps\attempts::get_sql()); }
