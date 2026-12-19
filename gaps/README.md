# Knowledge gaps (quiz_gaps)

Quiz report plugin for Moodle 4.5+. Adds **Results > Knowledge gaps** to a quiz.

For the current quiz only, one row per student: group(s), submitted attempts, questions
answered, correct, partially correct, incorrect, not answered (plus "awaiting marking" when
manually graded answers are pending).

* Counts submitted (finished) attempts only. In-progress, abandoned and preview attempts are ignored.
* Filter by group; sort by first name or surname; filter by first/last name initial; export (CSV, Excel, etc.).
* Outcome columns are colour coded; a competency bar shows correct / ALL questions as a % - questions not answered count as incorrect (red <40, amber 40-59, soft green 60-79, green 80+).
* Pie chart (all students shown) and stacked column chart (one column per student) above the table. Every percentage (charts, table, break-outs) is a share of all questions; not answered counts as incorrect; whole-number percentages always total 100 (largest remainder rounding).
* Same hover wording on both charts ("Correct: 11 (27%)"), student names rotated 90 degrees, and a data table behind each chart. Students with no attempts are shown as a labelled empty column. With more than 30 students the column chart is replaced by the message "There are too many results to display".
* The charts are drawn by an AMD module (amd/src/charts.js, built to amd/build/charts.min.js) using the Chart.js bundled with Moodle.
* Students in several groups show all their groups; students with no attempts show zeros.
* Stores no data; reads existing quiz attempt data.

Install: copy the `gaps` folder to `mod/quiz/report/gaps` (or upload the zip at
Site administration > Plugins > Install plugins), then run the upgrade.
* v0.4.0: click a student's number of submitted attempts to open a break-out table under their row (latest attempt first, date/time, answered, correct, partially correct, incorrect, not answered, competency; maximum 10 rows). It loads on demand through a Moodle fragment (lib.php, amd/src/attempts.js) and respects separate-groups mode.
* v0.5.0: two more charts under the pie and column chart - question outcomes by question type (Moodle's question type) and by level (the Level 1/2/3 question tag). Horizontal stacked bars, same hover wording, data tables behind each, all students in the selected group, not answered counted as incorrect. Questions without exactly one level tag are shown as "No level tag".
* v0.6.0: Quickest and Latest time under the competency bar; Time taken per attempt in the break-out; ⚡ possible rushed attempt (under half the quiz's median time AND competency below 40%; until the quiz has 5 submitted attempts the usual time is 10 seconds per question) and ↻ quick retry (new attempt within 30 seconds of a previous attempt below 40%). Export gains quickest/latest in seconds. Thresholds are constants in classes/pace.php.
* v0.7.0: the report has two tabs. **Answered questions** is everything above. **Skipped questions** looks for patterns in blank questions: blank rate by position in the quiz and by question type (horizontal bars), three plain statements (share of blanks in the last third, highest/lowest blank rate by type, fast attempts with blanks), the most frequently skipped questions (drawn at least 5 times, versions counted together) and a student table with % unanswered (amber from 20%, red from 40%), where blanks cluster and the question type left blank most often.
