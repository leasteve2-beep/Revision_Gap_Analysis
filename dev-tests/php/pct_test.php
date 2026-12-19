<?php
define('MOODLE_INTERNAL', true);
require '/home/claude/build/gaps/classes/percentages.php';
use quiz_gaps\percentages as P;
$fail = 0;
$check = function ($name, $got, $want) use (&$fail) { if ($got !== $want) { $fail++; echo "FAIL $name: got " . json_encode($got) . " want " . json_encode($want) . "\n"; } };
// Known cases.
$check('thirds never flatter correct', P::split(['correct'=>1,'partial'=>1,'incorrect'=>1]), ['correct'=>33,'partial'=>33,'incorrect'=>34]);
$check('11/0/27 of 38', P::split(['correct'=>11,'partial'=>0,'incorrect'=>27,'pending'=>0]), ['correct'=>29,'partial'=>0,'incorrect'=>71,'pending'=>0]);
$check('105/449/446', P::split(['correct'=>105,'partial'=>449,'incorrect'=>446]), ['correct'=>10,'partial'=>45,'incorrect'=>45]);
$check('all zero', P::split(['correct'=>0,'partial'=>0,'incorrect'=>0]), ['correct'=>0,'partial'=>0,'incorrect'=>0]);
$check('all correct', P::split(['correct'=>7,'partial'=>0,'incorrect'=>0]), ['correct'=>100,'partial'=>0,'incorrect'=>0]);
$check('half half', P::split(['correct'=>1,'incorrect'=>1]), ['correct'=>50,'incorrect'=>50]);
$check('format', P::format(11, 29), '11 (29%)');
// Fuzz: always 100, never more than 1 away from exact, never below floor.
mt_srand(42);
for ($i = 0; $i < 20000; $i++) {
    $n = mt_rand(2, 4);
    $keys = array_slice(['correct','partial','incorrect','pending'], 0, $n);
    $counts = [];
    foreach ($keys as $k) { $counts[$k] = mt_rand(0, mt_rand(0, 1) ? 5 : 400); }
    $t = array_sum($counts);
    $r = P::split($counts);
    if ($t == 0) { if (array_sum($r) !== 0) { $fail++; echo "FAIL zero total\n"; } continue; }
    if (array_sum($r) !== 100) { $fail++; echo "FAIL sum " . json_encode([$counts, $r]) . "\n"; break; }
    foreach ($counts as $k => $c) {
        $exact = 100 * $c / $t;
        if ($r[$k] < floor($exact) || $r[$k] > ceil($exact) || ($counts[$k] == 0 && $r[$k] != 0)) { $fail++; echo "FAIL range " . json_encode([$counts, $r]) . "\n"; break 2; }
    }
}
echo $fail ? "pct FAIL ($fail)\n" : "pct OK (6 cases + 20000 random)\n";
