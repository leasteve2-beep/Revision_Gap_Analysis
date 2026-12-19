<?php
namespace core_user { class fields { static function get_name_fields() { return ['firstname','lastname']; } } }
namespace {
define('MOODLE_INTERNAL', true);
$CFG = new stdClass; $CFG->libdir = '/nonexistent';
// load class body without table_sql dependency
$src = file_get_contents('/home/claude/build/gaps/classes/gaps_table.php');
$src = preg_replace('/require_once\(.*\);/', '', $src);
class_alias('stdClass', 'table_sql_stub'); eval('class table_sql {}');
eval('?>' . $src);
[$fields, $from, $where] = \quiz_gaps\gaps_table::get_sql_parts('', '');
$sql = "SELECT $fields FROM $from WHERE $where";
echo str_replace(['{user}','{quiz_attempts}','{question_attempts}','{question_attempt_steps}'],['user','quiz_attempts','question_attempts','question_attempt_steps'], $sql);
}
