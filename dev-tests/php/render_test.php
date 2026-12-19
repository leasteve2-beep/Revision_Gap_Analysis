<?php
// Runs the real quiz_gaps\charts code against minimal stand-ins for the Moodle functions it calls.
define('MOODLE_INTERNAL', true);
$string = [];
require '/home/claude/build/gaps/lang/en/quiz_gaps.php';
function get_string($key, $component = '', $a = null) {
    global $string;
    $core = ['fullnameuser' => 'User full name (unused now)']; // Core Moodle strings the plugin uses.
    if ($component === '' && isset($core[$key])) { return $core[$key]; }
    if (!isset($string[$key])) { throw new Exception("missing string $key"); }
    $text = $string[$key];
    if (is_object($a)) { foreach ((array) $a as $k => $v) { $text = str_replace('{$a->' . $k . '}', $v, $text); } }
    else if ($a !== null) { $text = str_replace('{$a}', (string) $a, $text); }
    return $text;
}
function fullname($row) { return trim($row->firstname . ' ' . $row->lastname); }
function s($t) { return htmlspecialchars((string) $t, ENT_QUOTES); }
class html_writer {
    public static function tag($name, $content = '', $attrs = null) {
        $a = '';
        foreach ((array) $attrs as $k => $v) { $a .= ' ' . $k . '="' . htmlspecialchars((string) $v, ENT_QUOTES) . '"'; }
        return "<$name$a>$content</$name>";
    }
}
class FakeRequires { public $calls = []; public function js_call_amd($m, $f, $args) { $this->calls[] = [$m, $f, $args]; } }
$PAGE = new stdClass(); $PAGE->requires = new FakeRequires();
require '/home/claude/build/gaps/classes/bands.php';
require '/home/claude/build/gaps/classes/percentages.php';
require '/home/claude/build/gaps/classes/charts.php';
use quiz_gaps\charts;

function row($first, $last, $att, $c, $p, $i, $na, $pend = 0) {
    return (object) ['firstname' => $first, 'lastname' => $last, 'numattempts' => $att, 'numcorrect' => $c, 'numpartial' => $p,
        'numincorrect' => $i, 'numnotanswered' => $na, 'numpending' => $pend];
}
$fail = 0;
$check = function ($name, $cond) use (&$fail) { if (!$cond) { $fail++; echo "FAIL: $name\n"; } };
$out = [];
$run = function ($label, $rows, $pending) use (&$out, $PAGE) {
    $PAGE->requires->calls = [];
    $html = charts::render($rows, $pending);
    $cfg = $PAGE->requires->calls ? $PAGE->requires->calls[0][2][0] : null;
    $out[$label] = ['html' => $html, 'config' => $cfg];
    return [$html, $cfg];
};

// A: eight students including no attempts, all skipped, and a very long name.
$rowsA = [
    row('Ava', 'Adams', 4, 11, 0, 27, 2), row('Ben', 'Brown', 2, 12, 3, 5, 0), row('Cara', 'Clarke', 1, 1, 1, 1, 0),
    row('Dev', 'Dhillon', 0, 0, 0, 0, 0), row('Elle', 'Evans', 1, 0, 0, 0, 10), row('Finn', 'Fox', 3, 30, 0, 0, 0),
    row('Gus', 'Grant', 2, 5, 5, 0, 3), row('Bartholomew', 'Featherstonehaugh-Cholmondeley', 1, 7, 0, 3, 0),
];
[$html, $cfg] = $run('A', $rowsA, false);
$check('A has column config', isset($cfg['column']) && isset($cfg['pie']));
$col = $cfg['column'];
$check('A 8 names', count($col['names']) === 8);
$check('A states', $col['states'] === ['ok', 'ok', 'ok', 'noattempts', 'ok', 'ok', 'ok', 'ok']);
$check('A statetexts', $col['statetexts'][3] === 'No submitted attempts' && $col['statetexts'][4] === '' && $col['statetexts'][0] === '');
$check('A 3 series (no pending)', count($col['series']) === 3 && $col['series'][0]['label'] === 'Correct');
foreach ($col['names'] as $i => $n) {
    $sum = array_sum(array_column(array_column($col['series'], 'percents'), $i));
    $check("A student $i percents total " . ($col['states'][$i] === 'ok' ? 100 : 0) . " (got $sum)", $sum === ($col['states'][$i] === 'ok' ? 100 : 0));
}
$check('A Ava hover wording', $col['series'][0]['tips'][0] === 'Correct: 11 (27%)' && $col['series'][2]['tips'][0] === 'Incorrect: 29 (73%)');
$check('A Cara thirds never flatter correct', [$col['series'][0]['percents'][2], $col['series'][1]['percents'][2], $col['series'][2]['percents'][2]] === [33, 33, 34]);
$check('A footers', $col['footers'][0] === 'Includes not answered: 2' && $col['footers'][1] === '' && $col['footers'][3] === '' && $col['footers'][4] === 'Includes not answered: 10');
// Pie: totals correct 66, partial 9, incorrect 36 => 111 answered; not answered 15.
$pie = $cfg['pie'];
$check('A pie counts (not answered folded into incorrect)', $pie['counts'] === [66, 9, 51]);
$check('A Elle all-skipped is a 100% incorrect column', $col['series'][2]['percents'][4] === 100 && $col['series'][2]['tips'][4] === 'Incorrect: 10 (100%)');
$check('A pie wording (66/111 = 59.46% gets the spare point)', $pie['tips'] === ['Correct: 66 (52%)', 'Partially correct: 9 (7%)', 'Incorrect: 51 (41%)']);
$check('A pie wording appears in the screen-reader text and both data tables', substr_count($html, '66 (52%)') === 3);
$pcts = array_map(function ($t) { preg_match('/\((\d+)%\)/', $t, $m); return (int) $m[1]; }, $pie['tips']);
$check('A pie percents total 100 (got ' . array_sum($pcts) . ')', array_sum($pcts) === 100);
$check('A pie footer', $pie['footer'] === 'Includes not answered: 15');
$check('A table has no-attempts tag', strpos($html, 'No attempts') !== false && strpos($html, 'gaps-noattempts') !== false);
$check('A details tables present', substr_count($html, '<details') === 2 && substr_count($html, 'Show chart data') === 2);
$check('A names escaped in html', strpos($html, 'Featherstonehaugh-Cholmondeley') !== false);

// B: 31 students -> message, no column chart, pie stays; zero-attempt students count.
$rowsB = [];
for ($i = 0; $i < 30; $i++) { $rowsB[] = row("S$i", 'Test', 1, 5, 0, 5, 0); }
$rowsB[] = row('None', 'Attempted', 0, 0, 0, 0, 0);
[$htmlB, $cfgB] = $run('B', $rowsB, false);
$check('B 31 students -> message', strpos($htmlB, 'There are too many results to display') !== false);
$check('B no column config', !isset($cfgB['column']) && isset($cfgB['pie']));
$check('B hint says 30', strpos($htmlB, 'Choose a group of 30 students or fewer') !== false);
// Exactly 30 including a zero-attempt student -> chart shown.
$rowsB2 = array_slice($rowsB, 1, 29); $rowsB2[] = $rowsB[30];
[$htmlB2, $cfgB2] = $run('B2', $rowsB2, false);
$check('B2 exactly 30 -> chart', isset($cfgB2['column']) && count($cfgB2['column']['names']) === 30);

// C: nobody has answered anything.
[$htmlC, $cfgC] = $run('C', [row('A', 'A', 0, 0, 0, 0, 0), row('B', 'B', 0, 0, 0, 0, 0)], false);
$check('C nothing to chart', $cfgC === null && strpos($htmlC, 'nothing to chart') !== false);

// D: awaiting marking is a fourth outcome.
[$htmlD, $cfgD] = $run('D', [row('Ann', 'Awaiting', 1, 4, 1, 2, 1, 3)], true);
$check('D 4 series', count($cfgD['column']['series']) === 4 && $cfgD['column']['series'][3]['label'] === 'Awaiting marking');
[$htmlE, $cfgE] = $run('E', [row('Only', 'Skipped', 1, 0, 0, 0, 5)], false);
$check('E skipping everything charts as 100% incorrect', $cfgE['pie']['tips'][2] === 'Incorrect: 5 (100%)');
$check('D percents total 100', array_sum(array_column(array_column($cfgD['column']['series'], 'percents'), 0)) === 100);

echo $fail ? "render FAIL ($fail)\n" : "render OK\n";
file_put_contents(__DIR__ . '/scenarios.json', json_encode($out));
