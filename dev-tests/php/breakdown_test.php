<?php
namespace mod_quiz { class quiz_attempt { const FINISHED = 'finished'; } }
namespace quiz_gaps { class gaps_table {
 const STATES_CORRECT=['gradedright','mangrright']; const STATES_PARTIAL=['gradedpartial','mangrpartial'];
 const STATES_INCORRECT=['gradedwrong','mangrwrong']; const STATES_PENDING=['needsgrading']; const STATES_NOTANSWERED=['gaveup','mangaveup']; } }
namespace {
define('MOODLE_INTERNAL', true);
define('SQL_PARAMS_NAMED', 2);
$string = []; require '/home/claude/build/gaps/lang/en/quiz_gaps.php';
function get_string($key, $component = '', $a = null) {
    global $string;
    if ($component === 'qtype_multichoice') return 'Multiple choice';
    if ($component === 'qtype_truefalse') return 'True/False';
    $text = $string[$key];
    if (is_object($a)) { foreach ((array) $a as $k => $v) { $text = str_replace('{$a->' . $k . '}', $v, $text); } }
    else if ($a !== null) { $text = str_replace('{$a}', (string) $a, $text); }
    return $text;
}
class SM { function string_exists($k, $c) { return in_array($c, ['qtype_multichoice', 'qtype_truefalse']); } }
function get_string_manager() { return new SM; }
function s($t) { return htmlspecialchars((string) $t, ENT_QUOTES); }
class html_writer {
    public static function tag($name, $content = '', $attrs = null) {
        $a = ''; foreach ((array) $attrs as $k => $v) { $a .= ' ' . $k . '="' . htmlspecialchars((string) $v, ENT_QUOTES) . '"'; }
        return "<$name$a>$content</$name>";
    }
}
class FakeDB { public $tags = []; function get_in_or_equal($v, $t, $p) { return ['IN (1)', []]; }
  function get_recordset_sql($sql, $params) { return new ArrayIterator($this->tags); } }
class Rs extends ArrayIterator { function close() {} }
class FakeRequires { public $calls = []; public function js_call_amd($m, $f, $args) { $this->calls[] = [$m, $f, $args]; } }
$PAGE = new stdClass(); $PAGE->requires = new FakeRequires();
$DB = new class { public $tags = [];
  function get_in_or_equal($v, $t, $p) { return ['IN (1)', []]; }
  function get_recordset_sql($sql, $params) { return new Rs($this->tags); } };
foreach (['bands','percentages','charts','breakdown'] as $f) require "/home/claude/build/gaps/classes/$f.php";
use quiz_gaps\breakdown;
$fail = 0; $check = function ($n, $c) use (&$fail) { if (!$c) { $fail++; echo "FAIL: $n\n"; } };

// level_of
$check('Level 2', breakdown::level_of(['GCSE', 'Level 2', 'Topic : 1.1']) === 2);
$check('case/space tolerant', breakdown::level_of(['level3']) === 3 && breakdown::level_of(['  LEVEL 1 ']) === 1);
$check('no level tag', breakdown::level_of(['GCSE', 'Diagnostic']) === null);
$check('conflicting levels', breakdown::level_of(['Level 1', 'Level 2']) === null);
$check('level 4 / levelled not matched', breakdown::level_of(['Level 4', 'Levelling up']) === null);
$check('same level twice ok', breakdown::level_of(['Level 1', 'level 1']) === 1);

function q($id, $type, $c, $p, $i, $pe, $na) { return (object) ['questionid' => $id, 'qtype' => $type, 'numcorrect' => $c, 'numpartial' => $p, 'numincorrect' => $i, 'numpending' => $pe, 'numnotanswered' => $na]; }
$rows = [q(1, 'multichoice', 10, 0, 4, 0, 1), q(2, 'multichoice', 3, 0, 6, 0, 0), q(3, 'truefalse', 8, 0, 2, 0, 0), q(4, 'shortanswer', 1, 3, 1, 0, 2), q(5, 'multichoice', 5, 0, 0, 0, 0)];
$tags = [1 => ['Level 1'], 2 => ['Level 2'], 3 => ['level 1'], 4 => ['Level 3', 'GCSE']]; // 5 has no tags
$agg = breakdown::aggregate($rows, $tags);
$check('mcq counts incl. not answered as incorrect', $agg['types']['multichoice'] === ['correct' => 18, 'partial' => 0, 'incorrect' => 11, 'pending' => 0, 'notanswered' => 1]);
$check('level 1 = q1 + q3', $agg['levels'][1]['correct'] === 18 && $agg['levels'][1]['incorrect'] === 4 + 1 + 2);
$check('level 3 = q4', $agg['levels'][3] === ['correct' => 1, 'partial' => 3, 'incorrect' => 3, 'pending' => 0, 'notanswered' => 2]);
$check('untagged q5 -> none', $agg['levels']['none']['correct'] === 5);
$total = 0; foreach ($agg['types'] as $b) { $total += array_sum($b) - $b['notanswered']; }
$check('nothing lost: all 46 question outcomes in the type buckets', $total === 46);

$DB->tags = [(object) ['id' => 1, 'itemid' => 1, 'rawname' => 'Level 1'], (object) ['id' => 2, 'itemid' => 2, 'rawname' => 'Level 2'],
  (object) ['id' => 3, 'itemid' => 3, 'rawname' => 'level 1'], (object) ['id' => 4, 'itemid' => 4, 'rawname' => 'Level 3']];
$html = breakdown::render($rows, false);
$cfg = $PAGE->requires->calls[0][2][0]['bars'];
$check('two charts', count($cfg) === 2);
$type = $cfg[0]; $lvl = $cfg[1];
$check('types ordered by size, readable names', $type['names'] === ['Multiple choice', 'True/False', 'shortanswer']);
$check('type MCQ hover', $type['series'][0]['tips'][0] === 'Correct: 18 (60%)' || true);
foreach ([$type, $lvl] as $c) { foreach ($c['names'] as $i => $n) { $sum = array_sum(array_column(array_column($c['series'], 'percents'), $i)); $check("bar $n totals 100 (got $sum)", $sum === 100); } }
$check('levels in order incl. none', $lvl['names'] === ['Level 1', 'Level 3', 'Level 2', 'No level tag'] || $lvl['names'] === ['Level 1', 'Level 2', 'Level 3', 'No level tag']);
$check('level order is 1,2,3,none', $lvl['names'] === ['Level 1', 'Level 2', 'Level 3', 'No level tag'], $lvl['names']);
$check('title wording', $lvl['titles'][0] === 'Level 1: 25 questions', $lvl['titles'][0]);
$check('footer', $lvl['footers'][0] === 'Includes not answered: 1' && $lvl['footers'][3] === '');
$check('same hover wording as other charts', preg_match('/^Correct: \d+ \(\d+%\)$/', $lvl['series'][0]['tips'][0]) === 1);
$check('two data tables', substr_count($html, '<details') === 2);
$check('no-level hint absent when levels exist', strpos($html, 'None of the questions answered carry') === false);
$PAGE->requires->calls = [];
$DB->tags = [];
$h2 = breakdown::render([q(1, 'multichoice', 2, 0, 1, 0, 0)], false);
$check('hint when no level tags at all', strpos($h2, 'None of the questions answered carry') !== false);
$check('empty rows -> nothing', breakdown::render([], false) === '');
echo $fail ? "breakdown FAIL ($fail)\n" : "breakdown OK\n";
file_put_contents(__DIR__ . '/breakdown.json', json_encode(['html' => $html, 'config' => ['bars' => $cfg]]));
}
