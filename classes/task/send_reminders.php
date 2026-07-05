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
 * Scheduled background task for sending automated appointment reminders
 *
 * @package    mod_scheduler
 * @copyright  2016 Henning Bostelmann and others (see README.txt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_scheduler\task;

defined('MOODLE_INTERNAL') || die();

require_once(dirname(__FILE__).'/../../mailtemplatelib.php');

/**
 * Scheduled background task for sending automated appointment reminders
 *
 * @package    mod_scheduler
 * @copyright  2016 Henning Bostelmann and others (see README.txt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_reminders extends \core\task\scheduled_task {

    /**
     * get_name
     *
     * @return string
     */
    public function get_name() {
        return get_string('sendreminders', 'mod_scheduler');
    }

    /**
     * execute
     */
    public function execute() {

        global $DB;

        $date = make_timestamp(date('Y'), date('m'), date('d'), date('H'), date('i'));

        // Find relevant slots in all schedulers.
        $select = 'emaildate > 0 AND emaildate <= ? AND starttime > ?';
        $slots = $DB->get_records_select('scheduler_slots', $select, array($date, $date), 'starttime');

        foreach ($slots as $slot) {
            // Get scheduler, slot and course.
            $scheduler = \mod_scheduler\model\scheduler::load_by_id($slot->schedulerid);
            $slotm = $scheduler->get_slot($slot->id);
            $course = $scheduler->get_courserec();
            // The recipient of a reminder is the student, so send one message per student,
            // using the first teacher of the slot as the sender.
            $teachers = $slotm->get_teachers();
            $teacher = reset($teachers);

            // Mark as sent (Do this first for safe fallback in case of an exception).
            $slot->emaildate = -1;
            $DB->update_record('scheduler_slots', $slot);

            if (!$teacher) {
                continue; // No teacher assigned to the slot, nobody to send on behalf of.
            }

            // Send reminder to all students in the slot.
            foreach ($slotm->get_appointments() as $appointment) {
                $student = \core_user::get_user($appointment->studentid);
                \core\cron::setup_user($student, $course);
                \scheduler_messenger::send_slot_notification($slotm,
                        'reminder', 'reminder', $teacher, $student, $teacher, $student, $course);
            }
        }
        \core\cron::setup_user();
    }
}
