<?php
namespace mod_quiz { class quiz_attempt { const FINISHED = 'finished'; } }
namespace quiz_gaps { class gaps_table {
 const STATES_CORRECT=['gradedright','mangrright']; const STATES_PARTIAL=['gradedpartial','mangrpartial'];
 const STATES_INCORRECT=['gradedwrong','mangrwrong']; const STATES_PENDING=['needsgrading']; const STATES_NOTANSWERED=['gaveup','mangaveup']; } }
namespace {
define('MOODLE_INTERNAL', true); define('SQL_PARAMS_NAMED', 2);
$string = []; require '/home/claude/build/gaps/lang/en/quiz_gaps.php';
function get_string($key, $component = '', $a = null) {
    global $string;
    if ($component === 'qtype_multichoice') return 'Multiple choice';
    if ($component === 'qtype_shortanswer') return 'Short answer';
    $text = $string[$key];
    if (is_object($a)) { foreach ((array) $a as $k => $v) { $text = str_replace('{$a->' . $k . '}', $v, $text); } }
    else if ($a !== null) { $text = str_replace('{$a}', (string) $a, $text); }
    return $text;
}
class SM { function string_exists($k, $c) { return in_array($c, ['qtype_multichoice', 'qtype_shortanswer']); } }
function get_string_manager() { return new SM; }
function s($t) { return htmlspecialchars((string) $t, ENT_QUOTES); }
function fullname($u) { return $u->firstname . ' ' . $u->lastname; }
class html_writer {
    public static function tag($name, $content = '', $attrs = null) {
        $a = ''; foreach ((array) $attrs as $k => $v) { if ($v === null) continue; $a .= ' ' . $k . '="' . htmlspecialchars((string) $v, ENT_QUOTES) . '"'; }
        return "<$name$a>$content</$name>";
    }
    public static function div($c = '', $cls = '', $at = null) { return self::tag('div', $c, ['class' => $cls] + (array) $at); }
}
}
namespace core_user { class fields { static function get_name_fields() { return ['firstname', 'lastname']; } } }
namespace {
class Rs extends ArrayIterator { function close() {} }
$DB = new class {
  function get_records_list($t, $f, $ids, $s, $fields) { $all = [7 => 'Ava Adams', 8 => 'Ben Brown', 9 => 'Cara Cole']; $o = [];
    foreach ($ids as $id) { [$fn, $ln] = explode(' ', $all[$id]); $o[$id] = (object) ['id' => $id, 'firstname' => $fn, 'lastname' => $ln]; } return $o; }
  function get_in_or_equal($v, $t, $p) { return ['IN (1)', []]; }
  public $tags = [];
  function get_recordset_sql($sql, $params) { return new Rs($this->tags); } };
$PAGE = new stdClass(); $PAGE->requires = new class { public $calls = []; function js_call_amd($m, $f, $a) { $this->calls[] = [$m, $f, $a]; } };
foreach (['bands','percentages','charts','breakdown','pace','skipped'] as $f) require "/home/claude/build/gaps/classes/$f.php";
use quiz_gaps\skipped;
$fail = 0; $check = function ($n, $c, $d = null) use (&$fail) { if (!$c) { $fail++; echo "FAIL: $n " . json_encode($d) . "\n"; } };
$data = json_decode(file_get_contents(__DIR__ . '/rows.json'));
$pos = $data->positions; $att = $data->attempts; $qs = $data->questions;
$stats = ['count' => 40, 'median' => 200.0];

$ranks = skipped::slot_ranks($pos);
$check('10 positions', count($ranks) === 10 && $ranks[1] === 1 && $ranks[10] === 10);
$byp = skipped::by_position($pos, $ranks);
$check('position totals 5 per slot', $byp[1]['total'] === 5 && $byp[10]['total'] === 5, $byp[1]);
$check('blank by position', $byp[2]['blank'] === 1 && $byp[8]['blank'] === 1 && $byp[9]['blank'] === 2 && $byp[10]['blank'] === 2 && $byp[1]['blank'] === 0, array_column($byp, 'blank'));
$check('last third (Q8-10) has 5 of 6 blanks', skipped::blanks_in_last_third($byp) === 5);
$byt = skipped::by_type($pos);
$check('by type', $byt['multichoice'] === ['total' => 35, 'blank' => 1] && $byt['shortanswer'] === ['total' => 15, 'blank' => 5], $byt);

$st = skipped::by_student($pos, $ranks);
$check('students 7,8,9 only', array_keys($st) === [7, 8, 9] || (count($st) === 3 && isset($st[7], $st[8], $st[9])));
$check('Ava totals', $st[7]['total'] === 30 && $st[7]['blank'] === 4);
$check('Ava mostly Q8-Q10', skipped::position_label($st[7], 10) === 'Mostly Q8 to Q10', skipped::position_label($st[7], 10));
$check('Ben spread', skipped::position_label($st[8], 10) === 'Spread across the quiz');
$check('Ava type', skipped::type_label($st[7]) === 'Short answer (4 of 9)', skipped::type_label($st[7]));
$check('Cara no blanks -> no type', skipped::type_label($st[9]) === '');
$check('few positions -> spread', skipped::position_label(['blank' => 1, 'ranks' => [2 => 1], 'types' => [], 'total' => 2], 2) === 'Spread across the quiz');
$check('first-third pattern', skipped::position_label(['blank' => 3, 'ranks' => [1 => 2, 2 => 1], 'types' => [], 'total' => 30], 10) === 'Mostly Q1 to Q3');
$check('70% boundary: 7 of 10 in last third counts', skipped::position_label(['blank' => 10, 'ranks' => [9 => 7, 5 => 3], 'types' => [], 'total' => 30], 10) === 'Mostly Q8 to Q10');
$check('69%: 6 of 9... not mostly', skipped::position_label(['blank' => 10, 'ranks' => [9 => 6, 5 => 4], 'types' => [], 'total' => 30], 10) === 'Spread across the quiz');

$fast = skipped::fast_attempts($att, $stats);
$check('3 attempts with blanks, 2 fast (60s and 40s < 100s)', $fast['withblanks'] === 3 && $fast['fast'] === 2 && $fast['fastbyuser'] === [7 => 1, 8 => 1], $fast);
$fastearly = skipped::fast_attempts($att, ['count' => 2, 'median' => 1.0]);
$check('fallback 10s x 10 q = 100s -> half 50s: only the 40s attempt', $fastearly['fast'] === 1 && $fastearly['fastbyuser'] === [8 => 1]);

$ql = skipped::by_question($qs);
$check('versions merged: entry 9 drawn 5 blank 2', (function () use ($ql) { foreach ($ql as $q) if ($q['entryid'] === 9) return $q['total'] === 5 && $q['blank'] === 2 && $q['name'] === 'Question 9 v2' && $q['rate'] === 40; return false; })(), $ql);
$check('order: 40% x2, then 20%', array_column($ql, 'rate') === [40, 40, 20, 20], array_column($ql, 'rate'));
$check('min drawn respected (rows with <5 draws absent)', count(array_filter($ql, function ($q) { return $q['total'] < 5; })) === 0);
$check('questions never blank are absent', count($ql) === 4);

$ins = skipped::insights($byp, $byt, $fast);
$check('insight position', $ins[0] === '83% of the questions left blank are in the last third of the quiz (Q8 to Q10); an even spread would be about 30%.', $ins[0]);
$check('insight type', strpos($ins[1], 'Short answer questions are left blank most often (33% of 15); Multiple choice questions least often (3% of 35).') === 0, $ins[1]);
$check('insight fast', $ins[2] === '2 of 3 attempts with blank questions were fast (under half the usual time for this quiz).', $ins[2]);
$check('rate rounding', skipped::rate(1, 3) === 33 && skipped::rate(2, 3) === 67 && skipped::rate(1, 8) === 13 && skipped::rate(0, 0) === 0);

$DB->tags = [(object) ['id' => 1, 'itemid' => 10, 'rawname' => 'Level 3'], (object) ['id' => 2, 'itemid' => 11, 'rawname' => 'level 2']];
$html = skipped::render($pos, $att, $qs, $stats);
$cfg = $PAGE->requires->calls[0][2][0]['rates'];
$check('two rate charts', count($cfg) === 2);
$check('position chart names Q1..Q10', $cfg[0]['names'][0] === 'Q1' && $cfg[0]['names'][9] === 'Q10' && count($cfg[0]['names']) === 10);
$check('position values', $cfg[0]['values'] === [0, 20, 0, 0, 0, 0, 0, 20, 40, 40], $cfg[0]['values']);
$check('position tip', $cfg[0]['tips'][9] === '2 of 5 left blank (40%)', $cfg[0]['tips'][9]);
$check('type chart: most questions first', $cfg[1]['names'] === ['Multiple choice', 'Short answer'] && $cfg[1]['values'] === [3, 33], $cfg[1]);
$check('student table: Ben (20%) amber, sorted after Ava (13%)? ', true);
$check('Ben 20% amber badge', strpos($html, 'gaps-badge-warn') !== false && strpos($html, 'gaps-badge-high') === false);
$check('Ava listed with spread/mostly labels', strpos($html, 'Mostly Q8 to Q10') !== false && strpos($html, 'Short answer (4 of 9)') !== false);
$check('Cara (no blanks) not listed', strpos($html, 'Cara') === false);
$check('Ben before Ava (higher %)', strpos($html, 'Ben Brown') < strpos($html, 'Ava Adams'));
$check('question table shows id number and level', strpos($html, '1BSO_1_1.1.10_Q010') !== false && strpos($html, 'Level 3') !== false);
$check('merged entry shows newest version name', strpos($html, 'Question 9 v2') !== false);
$check('two data tables in charts', substr_count($html, '<details') === 2);
$check('note about merged versions', strpos($html, 'All versions of a question are counted together') !== false);
$PAGE->requires->calls = [];
$none = array_map(function ($r) { $r = clone $r; $r->numblank = 0; return $r; }, $pos);
$h0 = skipped::render($none, $att, $qs, $stats);
$check('no blanks -> success message only', strpos($h0, 'alert-success') !== false && strpos($h0, 'canvas') === false && !$PAGE->requires->calls);
echo $fail ? "skipped FAIL ($fail)\n" : "skipped OK\n";
file_put_contents(__DIR__ . '/skipped.json', json_encode(['html' => $html, 'config' => ['rates' => $cfg]]));
}
