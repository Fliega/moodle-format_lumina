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

/**
 * Functions that Moodle calls.
 *
 * @package    format_lumina
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/format/lib.php');

use format_lumina\local\banner;

/**
 * Course format with a banner and picture cards.
 *
 * Everything that differs from the core is for viewing. While somebody edits, the core editor does all the work.
 *
 * @package    format_lumina
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class format_lumina extends core_courseformat\base {
    /**
     * The format uses sections.
     *
     * @return bool
     */
    public function uses_sections() {
        return true;
    }

    /**
     * The format uses the course index.
     *
     * @return bool
     */
    public function uses_course_index() {
        return true;
    }

    /**
     * Activities can be indented.
     *
     * @return bool
     */
    public function uses_indentation(): bool {
        return true;
    }

    /**
     * The format works with the reactive editor.
     *
     * @return bool
     */
    public function supports_components() {
        return true;
    }

    /**
     * The format works with requests in the background.
     *
     * @return stdClass
     */
    public function supports_ajax() {
        return (object) ['capable' => true];
    }

    /**
     * The first section can hold the announcements.
     *
     * @return bool
     */
    public function supports_news() {
        return true;
    }

    /**
     * Activities can be available without being shown on the course page.
     *
     * @param stdClass|cm_info $cm
     * @param stdClass|section_info $section
     * @return bool
     */
    public function allow_stealth_module_visibility($cm, $section) {
        return !$section->section || $section->visible;
    }

    /**
     * Sections can be deleted.
     *
     * @param int|stdClass|section_info $section
     * @return bool
     */
    public function can_delete_section($section) {
        return true;
    }

    /**
     * Learners open one section at a time from its card. Editors see all sections on one page.
     *
     * @return int
     */
    public function get_course_display(): int {
        return $this->show_editor() ? COURSE_DISPLAY_SINGLEPAGE : COURSE_DISPLAY_MULTIPAGE;
    }

    /**
     * Title of the list of sections.
     *
     * @return string
     */
    public function page_title(): string {
        return get_string('sectionoutline');
    }

    /**
     * Name of a section, escaped for HTML.
     *
     * @param int|stdClass|section_info $section
     * @return string
     */
    public function get_section_name($section) {
        $section = $this->get_section($section);
        if ((string) $section->name !== '') {
            return format_string($section->name, true, ['context' => $this->get_context()]);
        }
        return $this->get_default_section_name($section);
    }

    /**
     * Name of a section that has none of its own.
     *
     * @param int|stdClass|section_info $section
     * @return string
     */
    public function get_default_section_name($section) {
        $section = $this->get_section($section);
        return (int) $section->sectionnum === 0
            ? get_string('section0name', 'format_lumina')
            : get_string('sectionnumber', 'format_lumina', $section->sectionnum);
    }

    /**
     * Course settings of the format.
     *
     * @param bool $foreditform Whether labels and elements are needed
     * @return array
     */
    public function course_format_options($foreditform = false) {
        $options = [
            // Shown as plain text only. PARAM_TEXT would cut "p<0.05" after the p.
            'tagline' => ['default' => '', 'type' => PARAM_RAW_TRIMMED],
            'showstrip' => ['default' => 1, 'type' => PARAM_BOOL],
            'hiddensections' => ['default' => 1, 'type' => PARAM_INT],
        ];
        if (!$foreditform) {
            return $options;
        }
        $elements = [
            'tagline' => ['text', [['size' => 60, 'maxlength' => 200]]],
            'showstrip' => ['select', [[0 => new lang_string('no'), 1 => new lang_string('yes')]]],
            'hiddensections' => ['select', [[
                0 => new lang_string('hiddensections_locked', 'format_lumina'),
                1 => new lang_string('hiddensections_invisible', 'format_lumina'),
            ]]],
        ];
        foreach ($elements as $name => [$type, $attributes]) {
            $options[$name] += [
                'label' => new lang_string($name, 'format_lumina'),
                'help' => $name,
                'help_component' => 'format_lumina',
                'element_type' => $type,
                'element_attributes' => $attributes,
            ];
        }
        return $options;
    }

    /**
     * Saves the settings. Those that a former format of the course had too are kept.
     *
     * @param stdClass|array $data
     * @param stdClass|null $oldcourse Null for a new course
     * @return bool Whether something has changed
     */
    public function update_course_format_options($data, $oldcourse = null) {
        $data = (array) $data;
        foreach (array_keys($this->course_format_options()) as $key) {
            if (!array_key_exists($key, $data) && isset($oldcourse->$key)) {
                $data[$key] = $oldcourse->$key;
            }
        }
        if (isset($data['tagline'])) {
            $data['tagline'] = core_text::substr(trim($data['tagline']), 0, 200);
        }
        return $this->update_format_options($data);
    }

    /**
     * Settings for web services.
     *
     * @return array
     */
    public function get_config_for_external() {
        return $this->get_format_options();
    }
}

/**
 * Renames a section in place.
 *
 * @package format_lumina
 * @param string $itemtype
 * @param int $itemid
 * @param mixed $newvalue
 * @return \core\output\inplace_editable|null
 */
function format_lumina_inplace_editable($itemtype, $itemid, $newvalue) {
    global $DB, $CFG;
    require_once($CFG->dirroot . '/course/lib.php');
    if ($itemtype !== 'sectionname' && $itemtype !== 'sectionnamenl') {
        return null;
    }
    $section = $DB->get_record_sql(
        'SELECT s.* FROM {course_sections} s JOIN {course} c ON s.course = c.id WHERE s.id = ? AND c.format = ?',
        [$itemid, 'lumina'],
        MUST_EXIST
    );
    // The function of the base class checks the access.
    return course_get_format($section->course)->inplace_editable_update_section_name($section, $itemtype, $newvalue);
}

/**
 * Sends the files of the banner to people who may enter the course.
 *
 * @package format_lumina
 * @param stdClass $course
 * @param stdClass|null $cm
 * @param \core\context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool False if there is no such file
 */
function format_lumina_pluginfile(
    $course,
    $cm,
    $context,
    string $filearea,
    array $args,
    bool $forcedownload,
    array $options = []
): bool {
    if ($context->contextlevel != CONTEXT_COURSE || !in_array($filearea, banner::AREAS, true) || count($args) !== 2) {
        return false;
    }
    require_course_login($course);
    $file = get_file_storage()->get_file($context->id, 'format_lumina', $filearea, 0, '/', $args[1]);
    if ((int) $args[0] !== 0 || !$file || $file->is_directory()) {
        return false;
    }
    // Only pictures and videos are shown in the browser. Anything else could run scripts there.
    $forcedownload = $forcedownload || !in_array($file->get_mimetype(), banner::MIMETYPES, true);
    send_stored_file($file, DAYSECS, 0, $forcedownload, ['cacheability' => 'private'] + $options);
    return true;
}
