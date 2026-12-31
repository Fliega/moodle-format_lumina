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
 * Adds the banner to the backup of a course. The core keeps the settings.
 *
 * @package    format_lumina
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_format_lumina_plugin extends backup_format_plugin {
    /**
     * Data of the course.
     *
     * @return backup_plugin_element
     */
    protected function define_course_plugin_structure() {
        $plugin = $this->get_plugin_element(null, $this->get_format_condition(), 'lumina');
        $wrapper = new backup_nested_element($this->get_recommended_name(), ['id'], []);
        $plugin->add_child($wrapper);
        $wrapper->set_source_table('course', ['id' => backup::VAR_COURSEID]);
        foreach (banner::AREAS as $area) {
            $wrapper->annotate_files('format_lumina', $area, null);
        }
        return $plugin;
    }
}
