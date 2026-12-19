# Changelog

Newest first. Version numbers match `gaps/version.php`.

## 0.7.0 (20 Dec 2026)
- The report now has two tabs: **Answered questions** (everything from before) and **Skipped questions**.
- Skipped questions tab: % left blank by position in the quiz and by question type; three plain statements
  (share of blanks in the last third of the quiz, highest and lowest blank rate by type, attempts with blanks that were fast);
  most frequently skipped questions (drawn at least 5 times, all versions counted together, with level tag);
  student table with % unanswered (amber from 20%, red from 40%), where blanks cluster and the type left blank most often.
- Tabs are plain links, so each tab loads only its own data and charts are never drawn in a hidden tab.

## 0.6.0 (19 Dec 2026)
- Main table: **Quickest** and **Latest** time under the competency bar (CSV export gains both in seconds).
- Break-out: **Time taken** per attempt (start to submit; includes idle time).
- Flag for a **possible rushed attempt**: finished in under half of the quiz's usual time AND competency below 40.
  Usual time = median of all submitted attempts on the quiz once it has 5; before that 10 seconds per question.
- Flag for a **quick retry**: attempt started within 30 seconds of a previous attempt that scored below 40.
- Thresholds are constants in `gaps/classes/pace.php`.

## 0.5.0 (18 Dec 2026)
- Two charts under the pie and column chart: question outcomes **by question type** (Moodle's question type) and
  **by level** (question tag Level 1 / Level 2 / Level 3). Questions without exactly one level tag are shown as "No level tag".

## 0.4.0 (17 Dec 2026)
- **Competency** is correct / all questions; a question not answered counts as incorrect. Charts follow the same rule.
- Click a student's **Submitted attempts** to open a break-out table under their row (latest first, date/time,
  maximum 10 rows), loaded on demand through a Moodle fragment.

## 0.3.0 (16 Dec 2026)
- Pie and stacked column charts reworked: identical hover wording, data tables in one format (`n (p%)`),
  whole-number percentages that always total 100, student names rotated 90 degrees,
  "There are too many results to display" above 30 students.

## 0.2.0 (14 Dec 2026)
- Colour coding, competency bar, first pie and stacked column charts.

## 0.1.1 / 0.1.0 (Dec 2026)
- First version: one row per student with attempts, questions answered, correct, partially correct, incorrect,
  not answered; group filter, initials filter, export.
