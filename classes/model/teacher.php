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
 * A class for representing the assignment of a teacher to a scheduler slot.
 *
 * @package    mod_scheduler
 * @copyright  2026 Henning Bostelmann and others (see README.txt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_scheduler\model;

/**
 * A class for representing the assignment of a teacher to a scheduler slot.
 *
 * @copyright  2026 Henning Bostelmann and others (see README.txt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class teacher extends mvc_child_record_model {

    /**
     * get_table
     *
     * @return string
     */
    protected function get_table() {
        return 'scheduler_slot_teacher';
    }

    /**
     * teacher constructor.
     *
     * @param slot $slot
     */
    public function __construct(slot $slot) {
        parent::__construct();
        $this->data = new \stdClass();
        $this->set_parent($slot);
        $this->data->slotid = $slot->get_id();
    }

    /**
     * save
     */
    public function save() {
        $this->data->slotid = $this->get_parent()->get_id();
        parent::save();
    }

}
