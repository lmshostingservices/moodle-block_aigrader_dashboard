<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Scheduled task to send notification emails for ungraded essays
 *
 * @package    block_aigrader_dashboard
 * @copyright  2024 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_aigrader_dashboard\task;

/**
 * Sends scheduled notifications about ungraded essays.
 */
class send_notifications extends \core\task\scheduled_task {
    /**
     * Return the task name
     */
    public function get_name() {
        return get_string('task_send_notifications', 'block_aigrader_dashboard');
    }

    /**
     * Execute the task
     */
    public function execute() {
        global $DB, $CFG;

        $email = get_config('block_aigrader_dashboard', 'notification_email');
        if (empty($email)) {
            mtrace('AI Essay Grader dashboard: No notification email configured, skipping.');
            return;
        }

        $notifynew = get_config('block_aigrader_dashboard', 'notify_new_essays');
        $notifyoverdue = get_config('block_aigrader_dashboard', 'notify_overdue');
        $overduehours = (int) get_config('block_aigrader_dashboard', 'overdue_threshold') ?: 24;
        $frequency = get_config('block_aigrader_dashboard', 'notification_frequency') ?: 'daily';
        $ccemail = get_config('block_aigrader_dashboard', 'notification_cc');

        // Check frequency; only run at appropriate intervals.
        $lastchecked = get_config('block_aigrader_dashboard', 'last_notification_checked');
        $now = time();

        switch ($frequency) {
            case 'hourly':
                if ($lastchecked && ($now - $lastchecked) < 3600) {
                    return; // Silent skip; do not spam logs.
                }
                break;
            case 'daily':
                if ($lastchecked && ($now - $lastchecked) < 86400) {
                    return;
                }
                break;
            case 'weekly':
                if ($lastchecked && ($now - $lastchecked) < 604800) {
                    return;
                }
                break;
            // Instant notifications always proceed.
        }

        // Always update last checked time to prevent repeated cron runs.
        set_config('last_notification_checked', $now, 'block_aigrader_dashboard');

        // Get ungraded essay data.
        $ungradeddata = $this->get_ungraded_essays();

        if (empty($ungradeddata['courses'])) {
            mtrace('AI Essay Grader dashboard: no essays waiting.');
            return;
        }

        $overduethreshold = $now - ($overduehours * 3600);
        $hasnew = false;
        $hasoverdue = false;
        $newitems = [];
        $overdueitems = [];

        foreach ($ungradeddata['courses'] as $course) {
            foreach ($course['quizzes'] as $quiz) {
                if ($quiz['ungraded'] > 0) {
                    // Plain text for the email: multilang and filters applied, nothing escaped.
                    $item = [
                        'course' => format_string($course['name'], true, ['escape' => false]),
                        'quiz' => format_string($quiz['name'], true, ['escape' => false]),
                        'count' => $quiz['ungraded'],
                        'link' => $quiz['link'],
                    ];

                    // Check whether any are overdue.
                    if (!empty($quiz['oldest_ungraded']) && $quiz['oldest_ungraded'] < $overduethreshold) {
                        $hasoverdue = true;
                        $overdueitems[] = $item;
                    } else {
                        $hasnew = true;
                        $newitems[] = $item;
                    }
                }
            }
        }

        // Build and send email.
        $messageparts = [];

        if ($notifynew && $hasnew && !empty($newitems)) {
            $messageparts[] = get_string('email_new_intro', 'block_aigrader_dashboard');
            foreach ($newitems as $item) {
                $messageparts[] = '  - ' . get_string('email_item', 'block_aigrader_dashboard', (object)$item);
            }
            $messageparts[] = '';
        }

        if ($notifyoverdue && $hasoverdue && !empty($overdueitems)) {
            $messageparts[] = get_string('email_overdue_intro', 'block_aigrader_dashboard');
            foreach ($overdueitems as $item) {
                $messageparts[] = '  - ' . get_string('email_item_overdue', 'block_aigrader_dashboard', (object)$item);
            }
            $messageparts[] = '';
        }

        if (empty($messageparts)) {
            mtrace('AI Essay Grader dashboard: nothing to send under the current settings.');
            return;
        }

        // Compose email.
        $subject = $hasoverdue
            ? get_string('email_subject_overdue', 'block_aigrader_dashboard')
            : get_string('email_subject_new', 'block_aigrader_dashboard');

        $message = get_string('email_greeting', 'block_aigrader_dashboard') . "\n\n";
        $message .= implode("\n", $messageparts);
        $message .= "\n" . get_string('email_footer', 'block_aigrader_dashboard');

        // Send email using Moodle's email API.
        $admin = get_admin();
        $user = new \stdClass();
        $user->id = -1;
        $user->email = $email;
        $user->firstname = get_string('pluginname', 'block_aigrader_dashboard');
        $user->lastname = '';
        $user->maildisplay = 1;
        $user->mailformat = 1;

        $success = email_to_user($user, $admin, $subject, $message);

        if ($success) {
            mtrace('AI Essay Grader dashboard: notification sent.');

            // Send CC if configured.
            if (!empty($ccemail)) {
                $ccuser = clone $user;
                $ccuser->email = $ccemail;
                email_to_user($ccuser, $admin, $subject, $message);
                mtrace('AI Essay Grader dashboard: copy sent.');
            }
        } else {
            mtrace('AI Essay Grader dashboard: the notification could not be sent.');
        }
    }

    /**
     * Get ungraded essay data across all courses.
     *
     * v2.1.0: replaced with a delegation to locallib.php. The copy that lived here had
     * drifted from the block's version — it never received the RC3 rewrite (still running
     * a correlated MAX(sequencenumber) subquery per attempt row) and selected courseid as
     * its first column, which is not unique across quizzes, so get_records_sql() silently
     * discarded every quiz after the first in any course with more than one. Both faults
     * disappear with the shared implementation, which also applies the inactive-student
     * and blank-answer filters.
     *
     * Passing null reports on every course, preserving this task's site-wide scope.
     *
     * v2.2.0: the cache added for the block is deliberately bypassed here. The block can
     * afford figures that are a couple of minutes old; an email that tells someone there
     * is nothing to mark cannot. This task runs on its own schedule, so the extra query
     * costs nothing that matters.
     *
     * @return array{courses: array, total: int, overdue: int}
     */
    private function get_ungraded_essays() {
        global $CFG;
        require_once($CFG->dirroot . '/blocks/aigrader_dashboard/locallib.php');

        return block_aigrader_dashboard_get_ungraded_data(null, false);
    }
}
