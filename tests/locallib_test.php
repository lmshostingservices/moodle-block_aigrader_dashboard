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

namespace block_aigrader_dashboard;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/blocks/aigrader_dashboard/locallib.php');

#[\PHPUnit\Framework\Attributes\CoversFunction('block_aigrader_dashboard_grading_report_mode')]
/**
 * Tests for the block's helper functions.
 *
 * @package    block_aigrader_dashboard
 * @category   test
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class locallib_test extends \advanced_testcase {
    /**
     * "Grade now" opens the AI Essay Grader report only when it is installed, and Moodle's
     * manual grading report otherwise.
     *
     * @covers ::block_aigrader_dashboard_grading_report_mode
     */
    public function test_grading_report_mode(): void {
        $installed = (bool) \core_component::get_component_directory('quiz_aigrader');
        $mode = block_aigrader_dashboard_grading_report_mode();
        $this->assertSame($installed ? 'aigrader' : 'grading', $mode);
        // The report the link names must exist on this site.
        $this->assertNotNull(\core_component::get_component_directory('quiz_' . $mode));
    }
}
