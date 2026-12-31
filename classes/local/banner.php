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
 * Picture or video of the banner of a course.
 *
 * @package    format_lumina
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class banner {
    /** @var string File area of the picture or video */
    public const MEDIA = 'media';
    /** @var string File area of the picture that stands in for a video */
    public const POSTER = 'poster';
    /** @var string[] All file areas */
    public const AREAS = [self::MEDIA, self::POSTER];

    /** @var string[] Extensions of pictures */
    private const PICTURES = ['.jpg', '.jpeg', '.png', '.webp'];
    /** @var string[] Extensions of videos that all browsers play */
    private const VIDEOS = ['.mp4', '.webm'];
    /** @var string[] Types that are shown in the browser */
    public const MIMETYPES = ['image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/webm'];

    /** @var \core\context\course Context of the course */
    private readonly \core\context\course $context;

    /**
     * Banner of a course.
     *
     * @param \stdClass $course
     */
    public function __construct(
        /** @var \stdClass The course */
        private readonly \stdClass $course,
    ) {
        $this->context = \core\context\course::instance($course->id);
    }

    /**
     * Options of the file field.
     *
     * @param string $area
     * @param int $maxbytes Limit of the course
     * @return array
     */
    public static function file_options(string $area, int $maxbytes = 0): array {
        return [
            'subdirs' => 0,
            'maxfiles' => 1,
            'maxbytes' => $maxbytes,
            'accepted_types' => $area === self::MEDIA ? array_merge(self::PICTURES, self::VIDEOS) : self::PICTURES,
        ];
    }

    /**
     * Copies the files to where the form can change them.
     *
     * @return array Draft areas by field
     */
    public function prepare_form(): array {
        $data = [];
        foreach (self::AREAS as $area) {
            $draftid = file_get_submitted_draft_itemid($area);
            file_prepare_draft_area($draftid, $this->context->id, 'format_lumina', $area, 0, self::file_options($area));
            $data[$area] = $draftid;
        }
        return $data;
    }

    /**
     * Saves the files of the form.
     *
     * @param \stdClass $data
     */
    public function save(\stdClass $data): void {
        foreach (self::AREAS as $area) {
            $options = self::file_options($area, (int) $this->course->maxbytes);
            file_save_draft_area_files($data->$area, $this->context->id, 'format_lumina', $area, 0, $options);
        }
        \core\event\course_updated::create([
            'objectid' => $this->course->id,
            'context' => $this->context,
            'other' => [
                'shortname' => $this->course->shortname,
                'fullname' => $this->course->fullname,
                'updatedfields' => ['banner' => 1],
            ],
        ])->trigger();
    }

    /**
     * Addresses for the page.
     *
     * @return array video, type and picture. Empty texts where there is nothing
     */
    public function export(): array {
        $media = $this->file(self::MEDIA);
        $poster = $this->file(self::POSTER);
        $video = $media && str_starts_with((string) $media->get_mimetype(), 'video/');
        $picture = $video ? $poster : ($media ?? $poster);
        $fallback = '';
        if (!$picture && !$video) {
            $fallback = (string) \core_course\external\course_summary_exporter::get_course_image($this->course);
        }
        return [
            'video' => $video ? $this->url($media) : '',
            'type' => $video ? $media->get_mimetype() : '',
            'picture' => $picture ? $this->url($picture) : $fallback,
        ];
    }

    /**
     * File of an area.
     *
     * @param string $area
     * @return \stored_file|null
     */
    private function file(string $area): ?\stored_file {
        $files = get_file_storage()->get_area_files($this->context->id, 'format_lumina', $area, 0, 'id', false);
        $file = reset($files);
        return $file && in_array($file->get_mimetype(), self::MIMETYPES, true) ? $file : null;
    }

    /**
     * Address of a file. The time makes browsers load a replaced file of the same name.
     *
     * @param \stored_file $file
     * @return string
     */
    private function url(\stored_file $file): string {
        $url = \core\url::make_pluginfile_url(
            $this->context->id,
            'format_lumina',
            $file->get_filearea(),
            0,
            '/',
            $file->get_filename()
        );
        $url->param('rev', $file->get_timemodified());
        return $url->out(false);
    }
}
