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

namespace format_lumina\output\courseformat;

use core\output\renderer_base;

/**
 * Content of the course page: banner and cards, or the core editor.
 *
 * @package    format_lumina
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class content extends \core_courseformat\output\local\content {
    /** @var bool Adding a section after another one works in this format */
    protected $hasaddsection = true;

    /**
     * Template.
     *
     * @param renderer_base $renderer
     * @return string
     */
    public function get_template_name(renderer_base $renderer): string {
        return 'format_lumina/local/content';
    }

    /**
     * Data for the template.
     *
     * @param renderer_base $output
     * @return \stdClass
     */
    public function export_for_template(renderer_base $output) {
        $data = parent::export_for_template($output);
        if ($this->is_shell()) {
            $data->shell = (new course_shell($this->format))->export_for_template($output);
            $data->collapsemenu = false;
        } else if (!$this->format->get_sectionid() && has_capability('moodle/course:update', $this->format->get_context())) {
            $url = new \core\url('/course/format/lumina/banner.php', ['id' => $this->format->get_courseid()]);
            $data->bannerurl = $url->out(false);
        }
        return $data;
    }

    /**
     * Whether banner and cards are shown. The page of one section and the editor stay as in the core.
     *
     * @return bool
     */
    private function is_shell(): bool {
        return !$this->format->get_sectionid() && !$this->format->show_editor();
    }

    /**
     * Sections in the form of the core. With cards, only the first section is needed: it stands above them.
     *
     * @param renderer_base $output
     * @return array
     */
    protected function export_sections(renderer_base $output): array {
        if (!$this->is_shell()) {
            return parent::export_sections($output);
        }
        $first = $this->format->get_modinfo()->get_section_info(0);
        if (!$first || !$this->format->is_section_visible($first) || $this->is_empty($first)) {
            return [];
        }
        return [(new $this->sectionclass($this->format, $first))->export_for_template($output)];
    }

    /**
     * Whether a section shows neither a text nor an activity.
     *
     * @param \section_info $section
     * @return bool
     */
    private function is_empty(\section_info $section): bool {
        if (trim(strip_tags((string) $section->summary, '<img><video><audio><iframe>')) !== '') {
            return false;
        }
        $modinfo = $this->format->get_modinfo();
        foreach ($modinfo->sections[$section->sectionnum] ?? [] as $cmid) {
            $cm = $modinfo->get_cm($cmid);
            // Question banks are activities since Moodle 5.0 but never appear on the course page. Moodle 4.5 has no such method.
            $canshow = !method_exists($cm, 'is_of_type_that_can_display') || $cm->is_of_type_that_can_display();
            if ($canshow && $cm->is_visible_on_course_page()) {
                return false;
            }
        }
        return true;
    }
}
