<?php
namespace { define('MOODLE_INTERNAL', true); }
namespace { require '/home/claude/build/gaps/classes/bands.php';
$R = '#b22222'; $A = '#ffdead'; $S = '#91c591'; $G = '#228b22';
$cases = [[0,$R],[39,$R],[39.4,$R],[39.5,$A],[40,$A],[59,$A],[59.4,$A],[59.5,$S],[60,$S],[79,$S],[79.5,$G],[80,$G],[100,$G]];
$bad = 0;
foreach ($cases as [$in, $want]) { $got = \quiz_gaps\bands::color_for((float)$in); if ($got !== $want) { $bad++; echo "FAIL $in => $got (want $want)\n"; } }
echo $bad ? "bands FAIL\n" : "bands OK (" . count($cases) . " cases)\n"; }
