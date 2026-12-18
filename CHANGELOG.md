## [v2.5.2] - 2026-12-18

### Fixed

- **"Grade now" works without the AI Essay Grader report.** The links always opened the AI
  Essay Grader report (quiz_aigrader), so on a site without it they ended with "You cannot
  access this report". They now open Moodle's own manual grading report when the AI Essay
  Grader is not installed, and the AI Essay Grader report when it is. Raised in the Moodle
  Marketplace review (MMRT-378).

## [v2.5.1] - 2026-12-09

### Changed

- The block's helper functions now all start with the plugin's full name
  (block_aigrader_dashboard_...), as Moodle's coding rules ask. No change to how the block
  looks or works, and nothing to do after upgrading.

## [v2.5.0] - 2026-11-25

### What's new

- **Moodle Design System.** The block and the All courses page are built from Moodle Design
  System links, badges and alerts, with Font Awesome icons and the theme's own font. Every
  navigation is an MDS Link (Grade now, All courses, Activity report), status badges carry a
  short label with the waiting time beneath, the figures sit on clean cards, each quiz row
  shows the quiz with its course beneath, and the block follows Moodle's dark mode.
- **Accessible.** No WCAG 2.2 AA violations in light or dark mode; every Grade now link names
  its quiz for screen readers; the table has a caption and row headers.
- **Human oversight note (EU AI Act, Article 14).** A line under the table reminds graders that
  AI suggestions are drafts and that no mark reaches the gradebook until a grader approves it.
- **Paused AI suggestions are shown.** When the site has paused AI suggestions in the AI Essay
  Grader, the block says so.

### Fixed

- **All courses failed for teachers.** The link was shown to graders whose permission was
  checked at site level, where a course teacher has none, so the page refused them. Anyone who
  can grade in a course can now open it, and it lists only their courses.
- The title appeared twice, once in the block header and once inside the block.
- "Proctoring reports" and parts of the notification email were hard-coded in English; course
  and quiz names in the email now show without multi-language tags; the cron log no longer
  records email addresses.
- The All courses page carried its own inline styles; it now uses the block's stylesheet.

### Changed

- Name: **AI Essay Grader dashboard**, matching the AI Essay Grader. Labels are in sentence case.
- Supported Moodle versions are now 4.4 to 5.3, the versions tested in CI.

## [v2.4.0] - 2026-10-24

### What's new

- **A new look.** The block has been rebuilt to the LMS Labs design system: four headline
  figures across the top, then one clean row per quiz with a colour-coded status, and a
  total at the foot.
- **See what matters first.** Overdue quizzes sort to the top, then whatever has been
  waiting longest.
- **Status in words, not just colour.** Every row says *Overdue*, *Due soon* or *On time*
  and how long the oldest essay has been waiting, so the table reads correctly for anyone
  who cannot distinguish the colours.
- The *View all courses* page has been restyled to match.

### Notes

- Figures, overdue rules, permissions and the course list are unchanged. This release
  changes presentation only.
- The status shown is based on how long the oldest ungraded essay has been waiting against
  your overdue threshold, which is what the block has always measured.

## [v2.3.1] - 2026-10-22

### Fixed

- Register the Dashboard capability before older upgrade steps assign it, preventing
  a missing-capability error while upgrading an older Moodle installation.
- Preserve existing role permissions and context boundaries. No dashboard, image,
  pricing or credit-billing behaviour has changed.

## [v2.3.0] - 2026-10-02

### What's new

- **The dashboard no longer slows the site down.** On sites with a large attempt history
  the ungraded-essay calculation could take many seconds, and every page showing the block
  waited for it. The figures are now worked out by a scheduled task every five minutes, so
  pages simply read the finished result.
- **Much faster calculation.** The query now starts from essay questions and the responses
  actually awaiting marking, instead of examining every quiz attempt on the site and
  narrowing down afterwards.
- **No more pile-ups.** When the figures do need recalculating, one process does it while
  everyone else carries on with the previous result. Previously every visitor arriving at
  the same moment ran the calculation at once.
- **Overdue status is still live.** Only the counts are reused; whether an essay has passed
  your overdue threshold is worked out fresh every time.
- The default cache lifetime is now 15 minutes, comfortably longer than the refresh task.

### Notes for administrators

- A new scheduled task appears: **Refresh AI Grader Dashboard figures**, running every five
  minutes. Leave it enabled.
- Counts, overdue status, blank-answer exclusion, inactive-student filtering and course
  permissions are all unchanged.

## [v2.2.1] - 2026-09-11

### What's new

- Internal tidy-up only: a code comment that still described the previous version of a
  database query, and a defensive guard around a configuration constant. No change to how
  the block behaves.

## [v2.2.0] - 2026-09-10

### What's new

- **The dashboard loads much faster.** Ungraded essay figures are now reused for a short
  period instead of being recalculated on every single page, which makes a large
  difference on busy sites.
- **New setting: Dashboard cache lifetime.** Choose how fresh the figures should be
  (120 seconds by default), or set it to 0 to recalculate every time.
- **Overdue essays are still flagged the moment they are due.** Only the counts are
  reused; overdue status is always worked out fresh.
- **Notification emails always reflect the live queue**, never a cached figure.
- Faster, more efficient database queries, and full support for all databases Moodle runs
  on.

## [v2.1.4] - 2026-08-31

### Fixed
- Missing language string `grade_now`, which produced an "Invalid get_string() identifier" debugging notice on every page rendering the dashboard block and on the View-all page. The key was referenced in `block_aigrader_dashboard.php` and `viewall.php` but never defined in the English language pack. Language-pack-only change; no logic or schema changes.

## [v2.1.3] - 2026-08-30

### Changed
- RELEASE RECOVERY: Resolved Moodle Plugin CI code-style, PHPDoc, and CSS lint failures found in the immutable v2.1.2 release candidate. These are standards-only changes with no intended functional effect; the historical v2.1.0, v2.1.1, and v2.1.2 tags remain unchanged.

## [v2.1.2] - 2026-08-30

### Changed
- RELEASE RECOVERY: Republished the reviewed authoritative source under a new immutable tag with mandatory CI evidence. The v2.1.1 tag remains immutable but could not satisfy the release gate because it was created without the managed CI workflow. The immutable v2.1.2 candidate was correctly blocked after CI identified code-style failures.

## [v2.1.1] - 2026-08-29

### Changed
- RELEASE RECOVERY: Republished the reviewed authoritative source under a new immutable tag because the historical tag contained a different source tree. No functional changes.

# Changelog - AI Essay Grader dashboard block

All notable changes to this plugin will be documented in this file.

## [2.1.0] - 2026-08-03

### Added
- **Inactive student filter**: ungraded counts now only include students with an active
  enrolment in the course. Attempt rows survive suspension and unenrolment, so historical
  students previously inflated every figure the block reported. Implemented as an `EXISTS`
  against `{user_enrolments}` / `{enrol}` correlated on `c.id`, applying the same four
  conditions `get_enrolled_sql(..., $onlyactive = true)` uses in quiz_aigrader: active
  enrolment status, enabled enrolment method, current `timestart`/`timeend` window, and
  the existence of an enrolment row at all. `u.deleted = 0` is now also enforced — these
  queries never joined `{user}`, so deleted accounts were being counted regardless.
- **New setting** `block_aigrader_dashboard/hide_inactive_students`, defaulting to
  `inherit`, which defers to `quiz_aigrader/hide_inactive_students`. Explicit Yes/No values
  exist for sites running the block without the report plugin.

### Fixed
- **Dashboard total no longer disagrees with the grading queue.** Two causes, both resolved:
  the block counted essays with no content while the report page skipped them, and the block
  accepted only `quiz_attempts.state = 'finished'` while the report accepted a wider list.
  Blank answers are now excluded in SQL using the same "latest answer step" semantics as
  `quiz_aigrader::answer_is_blank()`, and the state list matches.
- **Notification email was silently under-reporting.** The task's query selected `courseid`
  as its first column and passed it to `get_records_sql()`, which keys results by that
  column — so in any course with more than one quiz, every quiz after the first was
  discarded before the email was built. Fixed by the consolidation below.

### Changed
- **Query consolidated to one copy.** The ungraded-essay query existed three times: in
  `block_aigrader_dashboard.php`, in `locallib.php`, and in `classes/task/send_notifications.php`.
  The copies had already drifted — the task never received the 1.9.8 RC3 rewrite and was
  still running a correlated `MAX(sequencenumber)` subquery per attempt row. `locallib.php`
  is now the single implementation; the block class and the task delegate to it.
  `aigrader_dashboard_get_ungraded_data()` accepts `null` to mean "every course", preserving
  the task's site-wide scope.
- `get_gradable_course_ids()` in the block class likewise delegates to the locallib function
  rather than duplicating it.

### Notes
- No database schema changes.
- Requires quiz_aigrader 3.9.7 for the shared setting; works standalone otherwise, filter on.

## [1.9.8] - 2026-03-11

### Performance
- `enrol_get_users_courses()` was called twice per page load (once in the view check and once in the data loader). The result is now computed once and passed through, eliminating a redundant enrollment DB query on every block render.
- Correlated subquery `SELECT MAX(sequencenumber) WHERE questionattemptid = qa.id` on `question_attempt_steps` replaced with a LEFT JOIN anti-pattern.
- Post-SQL per-row capability check loop removed entirely. Gradable course IDs are now pre-filtered before the main SQL runs, so only relevant courses enter the query.
- Site admin cap added: at most 500 most recently modified courses are queried for large installations, preventing runaway IN() queries.

## [1.9.7] - 2026-01-17

### Changed
- Version sync and stability improvements.

## [1.9.5] - 2025-12-22

### Changed
- Added official Moodle 5.x compatibility declaration (`$plugin->supported = [400, 500]`)



## [1.9.4] - 2025-12-20

### Changed
- Migrated to centralized download architecture
- Updated versioned ZIP filename

## [1.9.0] - 2025-12-18

### Added
- Quick links to all AI Grader plugins
- Credit balance display
- Plugin status indicators

### Changed
- Aligned design with lms-labs.com (Inter font, HSL colors)

## [1.0.0] - 2025-01-01

### Added
- Initial release
- Dashboard block for AI Grader plugin navigation
- Moodle 4.0+ compatibility
