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
use format_lumina\local\banner;
use format_lumina\local\covers;
use format_lumina\local\journey;

/**
 * Banner of the course and one card for each section.
 *
 * @package    format_lumina
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_shell implements \core\output\renderable, \core\output\templatable {
    /** @var int Characters of a description on a card */
    private const EXCERPT = 130;

    /** @var \core\context\course Context of the course */
    private readonly \core\context\course $context;
    /** @var journey Progress of the current user */
    private readonly journey $journey;

    /**
     * Prepares the page.
     *
     * @param \core_courseformat\base $format
     */
    public function __construct(
        /** @var \core_courseformat\base The course format */
        private readonly \core_courseformat\base $format,
    ) {
        $this->context = $format->get_context();
        $this->journey = new journey($format);
    }

    /**
     * Data for the template.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $cards = [];
        foreach ($this->format->get_modinfo()->get_section_info_all() as $section) {
            if ($section->sectionnum > 0 && !$section->is_delegated() && $this->format->is_section_visible($section)) {
                $cards[] = $this->card($section);
            }
        }
        return ['hero' => $this->hero(count($cards)), 'cards' => $cards, 'hascards' => $cards !== []];
    }

    /**
     * Banner.
     *
     * @param int $modules Number of cards
     * @return array
     */
    private function hero(int $modules): array {
        global $OUTPUT;
        $course = $this->format->get_course();
        $options = ['context' => $this->context, 'escape' => false];
        $tagline = trim((string) $course->tagline);
        $journey = $this->journey;
        return (new banner($course))->export() + $this->resume() + [
            'id' => \core\output\html_writer::random_id('flumina'),
            'title' => format_string($course->fullname, true, $options),
            'shortname' => format_string($course->shortname, true, $options),
            'tagline' => $tagline !== '' ? $this->line($tagline) : $this->excerpt((string) $course->summary, 180),
            'modules' => $modules,
            'onemodule' => $modules === 1,
            'tracked' => $journey->tracked && $journey->total > 0,
            'percent' => journey::percent($journey->done, $journey->total),
            'done' => $journey->done,
            'total' => $journey->total,
        ];
    }

    /**
     * The button that leads on.
     *
     * @return array resumeurl, resumelabel, resumename, resumesection and finished
     */
    private function resume(): array {
        $journey = $this->journey;
        if (!$journey->next) {
            return ['resumeurl' => '', 'finished' => $journey->tracked && $journey->total > 0];
        }
        return [
            'resumeurl' => $journey->next->url->out(false),
            'resumelabel' => get_string($journey->done ? 'resume' : 'start', 'format_lumina'),
            'resumename' => $journey->next->get_formatted_name(['escape' => false]),
            'resumesection' => $this->name($journey->nextsection),
            'finished' => false,
        ];
    }

    /**
     * Card of a section.
     *
     * @param \section_info $section
     * @return array
     */
    private function card(\section_info $section): array {
        $course = $this->format->get_course();
        $state = $this->journey->of($section);
        $number = (int) $section->sectionnum;
        $open = (bool) $section->uservisible;
        $info = $section->availableinfo ? \core_availability\info::format_info($section->availableinfo, $course) : '';
        $strip = $open && $course->showstrip ? covers::from_galleries($state['cms']) : [];
        $url = $open ? $this->format->get_view_url($section, ['navigation' => true]) : null;
        $count = count($state['cms']);
        return [
            'id' => (int) $section->id,
            'number' => $number,
            'name' => $this->name($section),
            'eyebrow' => (string) $section->name !== '' ? get_string('sectionnumber', 'format_lumina', $number) : '',
            'url' => $url ? $url->out(false) : '',
            // The description of a closed section stays hidden, as in the core.
            'cover' => $open ? covers::from_summary($section, $this->context) : '',
            'text' => $open ? $this->excerpt((string) $section->summary, self::EXCERPT) : '',
            'pattern' => ($number - 1) % covers::PATTERNS + 1,
            'locked' => !$open,
            'availability' => $info,
            'hidden' => !$section->visible,
            'current' => $this->journey->nextsection && (int) $this->journey->nextsection->id === (int) $section->id,
            'highlighted' => $this->format->is_section_current($section),
            'activities' => $open ? $count : 0,
            'oneactivity' => $count === 1,
            'tracked' => $state['total'] > 0,
            'done' => $state['done'],
            'total' => $state['total'],
            'percent' => journey::percent($state['done'], $state['total']),
            'complete' => $state['total'] > 0 && $state['done'] === $state['total'],
            'strip' => $strip,
            'hasstrip' => $strip !== [],
        ];
    }

    /**
     * Name of a section as plain text. The template escapes it.
     *
     * @param \section_info $section
     * @return string
     */
    private function name(\section_info $section): string {
        if ((string) $section->name === '') {
            return $this->format->get_default_section_name($section);
        }
        return format_string($section->name, true, ['context' => $this->context, 'escape' => false]);
    }

    /**
     * Beginning of a text without its formatting.
     *
     * @param string $html
     * @param int $length
     * @return string
     */
    private function excerpt(string $html, int $length): string {
        if (trim($html) === '') {
            return '';
        }
        // Filters could need scripts, and a cut text could end inside of their output, so tags like {mlang} are filtered as a line.
        $html = preg_replace('~<(br|/p|/div|/li|/h[1-6])\b[^>]*>~i', ' ', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);
        return shorten_text($this->line(trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text))), $length);
    }

    /**
     * Filters a line and returns it as plain text. The template escapes it.
     *
     * A "<" that starts no tag, as in "p<0.05", is protected: format_string() would cut the text there.
     *
     * @param string $text
     * @return string
     */
    private function line(string $text): string {
        $text = format_string(preg_replace('~<(?![a-z/!?])~i', '&lt;', $text), true, [
            'context' => $this->context,
            'escape' => false,
        ]);
        return str_replace('&lt;', '<', $text);
    }
}
