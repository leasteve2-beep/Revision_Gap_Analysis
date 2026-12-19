<?php
namespace mod_quiz { class quiz_attempt { const FINISHED = 'finished'; } }
namespace quiz_gaps { class gaps_table {
 const STATES_CORRECT=['gradedright','mangrright']; const STATES_PARTIAL=['gradedpartial','mangrpartial'];
 const STATES_INCORRECT=['gradedwrong','mangrwrong']; const STATES_PENDING=['needsgrading']; const STATES_NOTANSWERED=['gaveup','mangaveup']; } }
namespace {
define('MOODLE_INTERNAL', true);
$string = []; require '/home/claude/build/gaps/lang/en/quiz_gaps.php';
function get_string($key, $component = '', $a = null) {
    global $string;
    if ($component === 'langconfig') { return '%d/%m/%y, %H:%M'; }
    $text = $string[$key];
    if (is_object($a)) { foreach ((array) $a as $k => $v) { $text = str_replace('{$a->' . $k . '}', $v, $text); } }
    else if ($a !== null) { $text = str_replace('{$a}', (string) $a, $text); }
    return $text;
}
function s($t) { return htmlspecialchars((string) $t, ENT_QUOTES); }
function userdate($ts, $fmt) { return gmdate('d/m/y, H:i', $ts); }
class html_writer {
    public static function tag($name, $content = '', $attrs = null) {
        $a = ''; foreach ((array) $attrs as $k => $v) { $a .= ' ' . $k . '="' . htmlspecialchars((string) $v, ENT_QUOTES) . '"'; }
        return "<$name$a>$content</$name>";
    }
    public static function div($c = '', $cls = '', $at = null) { return self::tag('div', $c, ['class' => $cls] + (array) $at); }
    public static function span($c = '', $cls = '', $at = null) { return self::tag('span', $c, ['class' => $cls] + (array) $at); }
}
foreach (['bands','percentages','competency','pace','attempts'] as $f) require "/home/claude/build/gaps/classes/$f.php";
use quiz_gaps\pace; use quiz_gaps\attempts;
$fail = 0; $check = function ($n, $c, $d = null) use (&$fail) { if (!$c) { $fail++; echo "FAIL: $n " . json_encode($d) . "\n"; } };

// median
$check('median odd', pace::median([5, 1, 3]) === 3.0);
$check('median even', pace::median([4, 1, 3, 2]) === 2.5);
$check('median empty', pace::median([]) === null);
$check('idle tab does not move the median', pace::median([240, 250, 260, 270, 2700]) === 260.0);
// baseline
$check('fewer than 5 -> 10s per question', pace::baseline(4, 200.0, 10) === 100.0);
$check('5 or more -> median', pace::baseline(5, 200.0, 10) === 200.0);
// rushed: fast AND failing
$check('rushed: 40s of baseline 100, 30%', pace::is_rushed(40, 100.0, 30));
$check('not rushed: fast but accurate (fluency)', !pace::is_rushed(40, 100.0, 90));
$check('not rushed: failing but normal pace', !pace::is_rushed(80, 100.0, 10));
$check('boundary: exactly half is not fast', !pace::is_rushed(50, 100.0, 10));
$check('boundary: competency exactly 40 not failing', !pace::is_rushed(10, 100.0, 40));
$check('competency 39 failing', pace::is_rushed(10, 100.0, 39));
$check('no questions -> never rushed', !pace::is_rushed(1, 100.0, null));
// retry
$check('retry: 20s after a 30% attempt', pace::is_quick_retry(1000, 30, 1020));
$check('retry boundary 30s', pace::is_quick_retry(1000, 30, 1030) && !pace::is_quick_retry(1000, 30, 1031));
$check('no retry after a pass', !pace::is_quick_retry(1000, 60, 1010));
$check('no retry for first attempt', !pace::is_quick_retry(null, null, 1010));
// format
$check('fmt 45s', pace::format_duration(45) === '45s');
$check('fmt 4m 05s', pace::format_duration(245) === '4m 05s');
$check('fmt 1h 05m', pace::format_duration(3900) === '1h 05m');
$check('fmt 0s / null', pace::format_duration(0) === '0s' && pace::format_duration(null) === '–');
$check('fmt negative clamps', pace::format_duration(-5) === '0s');

function r($id,$n,$ts,$tf,$c,$p,$i,$pe,$na){ return (object)['id'=>$id,'attempt'=>$n,'timestart'=>$ts,'timefinish'=>$tf,'numcorrect'=>$c,'numpartial'=>$p,'numincorrect'=>$i,'numpending'=>$pe,'numnotanswered'=>$na]; }
// newest first. Attempt 4: 25s, 10% (rushed), started 10s after attempt 3 (fail) -> quick retry. Attempt 3: normal 200s fail, started 5 min after #2.
$rows = [
  r(4,4,2010,2035,1,0,9,0,0),    // rushed + retry
  r(3,3,2000-200,2000,2,0,8,0,0), // 200s, 20% -> normal pace, no flag (baseline 200)
  r(2,2,1400,1700,8,0,2,0,0),    // 300s, passed
  r(1,1,900,1000,6,0,4,0,0),     // 100s (<half of 200), 60% -> fluent not rushed
];
$stats = ['count' => 40, 'median' => 200.0];
$html = attempts::render($rows, 4, 'Ava Adams', $stats);
$check('time taken header', strpos($html, '>Time taken<') !== false);
$check('durations shown', strpos($html, '25s') !== false && strpos($html, '3m 20s') !== false && strpos($html, '5m 00s') !== false && strpos($html, '1m 40s') !== false);
$check('exactly one rushed flag', substr_count($html, 'gaps-flag gaps-rushed') === 1, substr_count($html, 'gaps-flag gaps-rushed'));
$check('exactly one retry flag', substr_count($html, 'gaps-flag gaps-retry') === 1);
$check('flags on the newest attempt row', strpos($html, 'gaps-rushed') < strpos($html, '>3<'));
$check('key shows median baseline', strpos($html, 'Usual time for this quiz: 3m 20s (the median of 40 submitted attempts).') !== false);
$check('key explains symbols', strpos($html, '⚡ Possible rushed attempt: finished in under 50% of the usual time for this quiz with a competency below 40%.') !== false);
// fallback with < 5 attempts: baseline = 10s * 10 questions = 100s -> half = 50s: 25s with 10% is rushed, 60s is not
$h2 = attempts::render([r(2,2,5000,5060,1,0,9,0,0), r(1,1,100,125,1,0,9,0,0)], 2, 'Ben', ['count' => 2, 'median' => 75.0]);
$check('fallback: 25s flagged, 60s not', substr_count($h2, 'gaps-flag gaps-rushed') === 1);
$check('fallback key', strpos($h2, '10 seconds per question, until 5 attempts have been submitted (2 so far).') !== false);
// the 11th row only feeds the retry check and is not displayed
$many = []; for ($k = 11; $k >= 1; $k--) { $many[] = r($k, $k, $k*1000, $k*1000+300, 9,0,1,0,0); }
$many[0] = r(11, 11, 11000+5, 11300, 9,0,1,0,0);   // started 5s after... previous (10) finished at 10300 -> no, 700s later
$hm = attempts::render($many, 11, 'Cara', $stats);
$check('10 rows shown not 11', substr_count($hm, '<tr>') === 11, substr_count($hm, '<tr>'));
$check('limit note', strpos($hm, 'Showing the latest 10 of 11 submitted attempts.') !== false);
// the oldest SHOWN row gets its retry flag from the hidden 11th row
$edge = []; for ($k = 11; $k >= 1; $k--) { $edge[] = r($k, $k, $k*10000, $k*10000+300, 9,0,1,0,0); }
$edge[9] = r(2, 2, 20000, 20300, 9,0,1,0,0);
$edge[10] = r(1, 1, 5000, 19990, 1,0,9,0,0);       // 11th (hidden) attempt: failed (10%), finished 19990, attempt 2 started 20000 -> 10s
$he = attempts::render($edge, 11, 'Dev', $stats);
$check('hidden 11th row triggers retry flag on the 10th shown', substr_count($he, 'gaps-flag gaps-retry') === 1, substr_count($he, 'gaps-flag gaps-retry'));
echo $fail ? "pace FAIL ($fail)\n" : "pace OK\n";
file_put_contents(__DIR__ . '/attempts.html', $html);
}
