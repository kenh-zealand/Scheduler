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
 * Unit tests for the MVC model classes
 *
 * @package    mod_scheduler
 * @copyright  2014 Henning Bostelmann and others (see README.txt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_scheduler;

defined('MOODLE_INTERNAL') || die();

use \mod_scheduler\model\scheduler;
use \mod_scheduler\model\appointment_factory;
use \mod_scheduler\model\teacher_factory;

global $CFG;
require_once($CFG->dirroot . '/mod/scheduler/locallib.php');

/**
 * Unit tests for the MVC model classes
 *
 * @group mod_scheduler
 * @copyright  2014 Henning Bostelmann and others (see README.txt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class model_test extends \advanced_testcase {

    /**
     * @var int Course_modules id used for testing
     */
    protected $moduleid;

    /**
     * @var int Course id used for testing
     */
    protected $courseid;

    /**
     * @var int Scheduler id used for testing
     */
    protected $schedulerid;

    /**
     * @var int User id used for testing
     */
    protected $userid;

    protected function setUp(): void {
        global $DB, $CFG;

        $this->resetAfterTest(true);

        $course = $this->getDataGenerator()->create_course();
        $options = array();
        $options['slottimes'] = array();
        $options['slotstudents'] = array();
        for ($c = 0; $c < 4; $c++) {
            $options['slottimes'][$c] = time() + ($c + 1) * DAYSECS;
            $options['slotstudents'][$c] = array($this->getDataGenerator()->create_user()->id);
        }
        $options['slottimes'][4] = time() + 10 * DAYSECS;
        $options['slottimes'][5] = time() + 11 * DAYSECS;
        $options['slotstudents'][5] = array(
                                            $this->getDataGenerator()->create_user()->id,
                                            $this->getDataGenerator()->create_user()->id
                                           );

        $scheduler = $this->getDataGenerator()->create_module('scheduler', array('course' => $course->id), $options);
        $coursemodule = $DB->get_record('course_modules', array('id' => $scheduler->cmid));

        $this->schedulerid = $scheduler->id;
        $this->moduleid  = $coursemodule->id;
        $this->courseid  = $coursemodule->course;
        $this->userid = 2;  // Admin user.
    }

    /**
     * Test loading a scheduler instance from the database
     *
     * @covers \mod_scheduler\model\scheduler::load_by_coursemodule_id
     */
    public function test_scheduler() {
        global $DB;

        $dbdata = $DB->get_record('scheduler', array('id' => $this->schedulerid));

        $instance = scheduler::load_by_coursemodule_id($this->moduleid);

        $this->assertEquals( $dbdata->name, $instance->get_name());

    }

    /**
     * Test the "appointment" data object
     * (basic functionality, with minimal reference to slots)
     *
     * @covers \mod_scheduler\model\scheduler::load_by_coursemodule_id
     */
    public function test_appointment() {

        global $DB;

        $instance = scheduler::load_by_coursemodule_id($this->moduleid);
        $slot = array_values($instance->get_slots())[0];
        $factory = new appointment_factory($slot);

        $user = $this->getdataGenerator()->create_user();

        $app0 = new \stdClass();
        $app0->slotid = 1;
        $app0->studentid = $user->id;
        $app0->attended = 0;
        $app0->grade = 0;
        $app0->appointmentnote = 'testnote';
        $app0->teachernote = 'confidentialtestnote';
        $app0->timecreated = time();
        $app0->timemodified = time();

        $id1 = $DB->insert_record('scheduler_appointment', $app0);

        $appobj = $factory->create_from_id($id1);
        $this->assertEquals($user->id, $appobj->studentid);
        $this->assertEquals(fullname($user), fullname($appobj->get_student()));
        $this->assertFalse($appobj->is_attended());
        $this->assertEquals(0, $appobj->grade);

        $app0->attended = 1;
        $app0->grade = -7;
        $id2 = $DB->insert_record('scheduler_appointment', $app0);

        $appobj = $factory->create_from_id($id2);
        $this->assertEquals($user->id, $appobj->studentid);
        $this->assertEquals(fullname($user), fullname($appobj->get_student()));
        $this->assertTrue($appobj->is_attended());
        $this->assertEquals(-7, $appobj->grade);

    }

    /**
     * Test the "teacher" data object and the corresponding slot methods
     * for managing the list of teachers assigned to a slot.
     *
     * @covers \mod_scheduler\model\slot::set_teacherids
     * @covers \mod_scheduler\model\slot::get_teacherids
     * @covers \mod_scheduler\model\slot::get_teachers
     * @covers \mod_scheduler\model\slot::is_teacher
     */
    public function test_teacher() {

        $instance = scheduler::load_by_coursemodule_id($this->moduleid);
        $slot = array_values($instance->get_slots())[0];
        $factory = new teacher_factory($slot);

        $teacher1 = $this->getDataGenerator()->create_user();
        $teacher2 = $this->getDataGenerator()->create_user();

        $this->assertSame([], $slot->get_teacherids());
        $this->assertFalse($slot->is_teacher($teacher1->id));

        $slot->set_teacherids([$teacher1->id, $teacher2->id]);
        $slot->save();

        $this->assertEqualsCanonicalizing([$teacher1->id, $teacher2->id], $slot->get_teacherids());
        $this->assertTrue($slot->is_teacher($teacher1->id));
        $this->assertTrue($slot->is_teacher($teacher2->id));

        $teachers = $slot->get_teachers();
        $this->assertEqualsCanonicalizing([$teacher1->id, $teacher2->id], array_keys($teachers));
        $this->assertEquals(fullname($teacher1), fullname($teachers[$teacher1->id]));

        // Replacing the set of teachers drops the previous assignment entirely.
        $slot->set_teacherids([$teacher2->id]);
        $slot->save();

        $this->assertEquals([$teacher2->id], $slot->get_teacherids());
        $this->assertFalse($slot->is_teacher($teacher1->id));

        // The teacher_factory follows the same create-from-id pattern as appointment_factory.
        $teacherrecordid = array_keys($this->getdb_scheduler_slot_teacher($slot->get_id()))[0];
        $teacherobj = $factory->create_from_id($teacherrecordid);
        $this->assertEquals($teacher2->id, $teacherobj->teacherid);
    }

    /**
     * Small helper to fetch scheduler_slot_teacher rows for a slot, keyed by id.
     *
     * @param int $slotid
     * @return array
     */
    private function getdb_scheduler_slot_teacher($slotid) {
        global $DB;
        return $DB->get_records('scheduler_slot_teacher', array('slotid' => $slotid));
    }

}
