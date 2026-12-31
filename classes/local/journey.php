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

namespace format_lumina\local;

/**
 * How far a person has come in a course, and what comes next.
 *
 * All numbers count only what this person can open. Activities in subsections belong to the section around them.
 *
 * @package    format_lumina
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class journey {
    /** @var array Numbers and activities by section id */
    private array $sections = [];
    /** @var \completion_info Completion of the course */
    private readonly \completion_info $completion;
    /** @var bool Whether progress is recorded for this person */
    public readonly bool $tracked;
    /** @var \cm_info|null First activity that is not done */
    public ?\cm_info $next = null;
    /** @var \section_info|null Section of the next activity */
    public ?\section_info $nextsection = null;
    /** @var int Activities done */
    public int $done = 0;
    /** @var int Activities that can be done */
    public int $total = 0;

    /**
     * Reads the state of the current user.
     *
     * @param \core_courseformat\base $format
     */
    public function __construct(
        /** @var \core_courseformat\base The course format */
        private readonly \core_courseformat\base $format,
    ) {
        global $CFG, $USER;
        require_once($CFG->libdir . '/completionlib.php');
        $this->completion = new \completion_info($format->get_course());
        $this->tracked = $this->completion->is_enabled() && isloggedin() && !isguestuser()
            && $this->completion->is_tracked_user($USER->id);
        foreach ($format->get_modinfo()->get_section_info_all() as $section) {
            if (!$section->is_delegated() && $section->uservisible) {
                $this->read_section($section);
            }
        }
    }

    /**
     * Counts the activities of a section.
     *
     * @param \section_info $section
     */
    private function read_section(\section_info $section): void {
        $row = ['cms' => $this->activities($section), 'done' => 0, 'total' => 0];
        foreach ($row['cms'] as $cm) {
            if (!$this->tracked || !$this->completion->is_enabled($cm)) {
                continue;
            }
            $row['total']++;
            $state = (int) $this->completion->get_data($cm, true)->completionstate;
            if ($state === COMPLETION_COMPLETE || $state === COMPLETION_COMPLETE_PASS) {
                $row['done']++;
            } else if (!$this->next && $cm->url) {
                $this->next = $cm;
                $this->nextsection = $section;
            }
        }
        $this->done += $row['done'];
        $this->total += $row['total'];
        $this->sections[$section->id] = $row;
    }

    /**
     * Activities of a section and its subsections that this person can open.
     *
     * @param \section_info $section
     * @return \cm_info[]
     */
    private function activities(\section_info $section): array {
        $modinfo = $this->format->get_modinfo();
        $result = [];
        foreach ($modinfo->sections[$section->sectionnum] ?? [] as $cmid) {
            $cm = $modinfo->get_cm($cmid);
            $inner = $cm->get_delegated_section_info();
            if ($inner && $inner->uservisible && $cm->uservisible) {
                array_push($result, ...$this->activities($inner));
            } else if (!$inner && $cm->uservisible && $cm->is_visible_on_course_page()) {
                $result[] = $cm;
            }
        }
        return $result;
    }

    /**
     * State of a section.
     *
     * @param \section_info $section
     * @return array cms, done and total
     */
    public function of(\section_info $section): array {
        return $this->sections[$section->id] ?? ['cms' => [], 'done' => 0, 'total' => 0];
    }

    /**
     * Whole percent. It says 100 only when really everything is done.
     *
     * @param int $done
     * @param int $total
     * @return int
     */
    public static function percent(int $done, int $total): int {
        return $total ? (int) floor(100 * $done / $total) : 0;
    }
}
