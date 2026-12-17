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
