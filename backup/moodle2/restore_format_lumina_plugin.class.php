<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

use format_lumina\local\banner;

/**
 * Brings the banner back with a course.
 *
 * @package    format_lumina
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_format_lumina_plugin extends restore_format_plugin {
    /**
     * What is read.
     *
     * @return restore_path_element[]
     */
    protected function define_course_plugin_structure(): array {
        return [new restore_path_element($this->get_namefor('course'), $this->get_pathfor(''))];
    }

    /**
     * There is nothing to store. The files follow afterwards.
     *
     * @param array $data
     */
    public function process_format_lumina_course($data): void {
    }

    /**
     * Restores the files. A course that has a banner keeps it, unless its content is replaced.
     */
    protected function after_execute_course(): void {
        $context = $this->task->get_contextid();
        foreach (banner::AREAS as $area) {
            if (get_file_storage()->is_area_empty($context, 'format_lumina', $area)) {
                $this->add_related_files('format_lumina', $area, null);
            }
        }
    }
}
