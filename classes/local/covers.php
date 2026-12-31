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
 * Pictures of the section cards.
 *
 * @package    format_lumina
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class covers {
    /** @var int Number of generated backgrounds in the style sheet */
    public const PATTERNS = 8;

    /**
     * Address of the first picture in the description of a section.
     *
     * @param \section_info $section
     * @param \core\context\course $context
     * @return string Empty without a picture
     */
    public static function from_summary(\section_info $section, \core\context\course $context): string {
        global $CFG;
        if (stripos((string) $section->summary, '<img') === false) {
            return '';
        }
        require_once($CFG->libdir . '/filelib.php');
        $html = file_rewrite_pluginfile_urls(
            $section->summary,
            'pluginfile.php',
            $context->id,
            'course',
            'section',
            $section->id
        );
        if (!preg_match('/<img\b[^>]*?\ssrc\s*=\s*(["\'])(.*?)\1/is', $html, $found)) {
            return '';
        }
        $url = trim(html_entity_decode($found[2], ENT_QUOTES | ENT_HTML5));
        // Addresses like "javascript:" or "data:" have no place here.
        return preg_match('~^(https?:)?//~i', $url) || str_starts_with($url, '/') ? $url : '';
    }

    /**
     * Pictures from the galleries of a section, as far as this person may see them.
     *
     * @param \cm_info[] $cms Activities that this person can open
     * @param int $limit
     * @return array Each with thumb, alt and url
     */
    public static function from_galleries(array $cms, int $limit = 3): array {
        // The gallery is a plugin of its own. Without it the cards have no preview.
        if (!class_exists(\mod_lumina\local\feed::class)) {
            return [];
        }
        $pictures = [];
        foreach ($cms as $cm) {
            if ($cm->modname !== 'lumina' || !has_capability('mod/lumina:view', $cm->context)) {
                continue;
            }
            $feed = new \mod_lumina\local\feed(\mod_lumina\local\gallery::from_cmid((int) $cm->id));
            foreach ($feed->page(['limit' => $limit - count($pictures)])['items'] as $item) {
                $url = new \core\url('/mod/lumina/view.php', ['id' => $cm->id, 'item' => $item['id']]);
                $pictures[] = ['thumb' => $item['thumb'], 'alt' => $item['alt'], 'url' => $url->out(false)];
            }
            if (count($pictures) >= $limit) {
                break;
            }
        }
        return $pictures;
    }
}
