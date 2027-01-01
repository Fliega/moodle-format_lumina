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

use format_lumina\output\courseformat\course_shell;

/**
 * Tests of the course page: progress, next activity, cards and banner.
 *
 * @package    format_lumina
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \format_lumina\local\journey
 * @covers \format_lumina\local\covers
 * @covers \format_lumina\local\banner
 * @covers \format_lumina\output\courseformat\course_shell
 * @covers \format_lumina\output\courseformat\content
 * @covers \format_lumina
 */
final class course_page_test extends \advanced_testcase {
    /** @var \stdClass Course with four sections */
    private \stdClass $course;
    /** @var \stdClass Learner */
    private \stdClass $student;
    /** @var \stdClass[] Pages by name */
    private array $pages = [];

    /**
     * A course with two pages in the first section and one in the second.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course([
            'format' => 'lumina',
            'numsections' => 4,
            'enablecompletion' => 1,
            'fullname' => 'Art & Design',
        ], ['createsections' => true]);
        $this->student = $generator->create_and_enrol($this->course);
        foreach (['One' => 1, 'Two' => 1, 'Three' => 2] as $name => $section) {
            $this->pages[$name] = $generator->create_module('page', [
                'course' => $this->course->id,
                'name' => $name,
                'section' => $section,
                'completion' => COMPLETION_TRACKING_MANUAL,
            ]);
        }
    }

    /**
     * Data of the page for a person.
     *
     * @param \stdClass|null $user The learner by default
     * @return array
     */
    private function shell(?\stdClass $user = null): array {
        global $COURSE, $PAGE;
        $this->setUser($user ?? $this->student);
        // Otherwise a changed course would be read from the last page.
        $COURSE = get_site();
        $PAGE = new \moodle_page();
        $PAGE->set_course(get_course($this->course->id));
        \core_courseformat\base::reset_course_cache($this->course->id);
        return (new course_shell(course_get_format($this->course->id)))->export_for_template($PAGE->get_renderer('core'));
    }

    /**
     * Changes a section.
     *
     * @param int $number
     * @param array $data
     */
    private function section(int $number, array $data): void {
        $section = get_fast_modinfo($this->course->id)->get_section_info($number);
        course_update_section($this->course->id, $section, $data);
    }

    /**
     * Marks a page as done.
     *
     * @param string $name
     */
    private function done(string $name): void {
        $completion = new \completion_info($this->course);
        $cm = get_coursemodule_from_id('page', $this->pages[$name]->cmid);
        $completion->update_state($cm, COMPLETION_COMPLETE, $this->student->id);
    }

    /**
     * Progress and the way on.
     */
    public function test_progress(): void {
        $page = $this->shell();
        $this->assertCount(4, $page['cards']);
        $this->assertSame('Art & Design', $page['hero']['title']);
        $this->assertSame([0, 0, 3], [$page['hero']['percent'], $page['hero']['done'], $page['hero']['total']]);
        $this->assertSame('One', $page['hero']['resumename']);
        $this->assertSame(get_string('start', 'format_lumina'), $page['hero']['resumelabel']);
        $this->done('One');
        $page = $this->shell();
        $this->assertSame('Two', $page['hero']['resumename']);
        $this->assertSame(33, $page['hero']['percent']);
        $card = $page['cards'][0];
        $this->assertSame([50, true, false], [$card['percent'], $card['current'], $card['complete']]);
        $this->done('Two');
        $this->done('Three');
        $page = $this->shell();
        $this->assertTrue($page['hero']['finished']);
        $this->assertSame('', $page['hero']['resumeurl']);
        $this->assertSame([100, true], [$page['cards'][1]['percent'], $page['cards'][1]['complete']]);
        $this->assertFalse($page['cards'][2]['tracked']);
    }

    /**
     * One hundred percent means everything, also with many activities.
     */
    public function test_percent(): void {
        $this->assertSame(99, journey::percent(299, 300));
        $this->assertSame(100, journey::percent(300, 300));
        $this->assertSame(0, journey::percent(0, 0));
    }

    /**
     * Hidden activities neither count nor lead anywhere.
     */
    public function test_hidden_activity(): void {
        set_coursemodule_visible($this->pages['One']->cmid, 0);
        $page = $this->shell();
        $this->assertSame('Two', $page['hero']['resumename']);
        $this->assertSame(2, $page['hero']['total']);
        $this->assertSame(1, $page['cards'][0]['activities']);
    }

    /**
     * Hidden sections are left out, or closed without anything of their content.
     */
    public function test_hidden_section(): void {
        $this->section(1, ['visible' => 0, 'name' => 'Secret plan', 'summary' => '<p>Exam in <b>May</b></p>']);
        $this->assertCount(3, $this->shell()['cards']);
        course_get_format($this->course->id)->update_course_format_options(['hiddensections' => 0]);
        $card = $this->shell()['cards'][0];
        $this->assertTrue($card['locked']);
        $this->assertSame(['', '', '', 0], [$card['url'], $card['text'], $card['cover'], $card['total']]);
        $this->assertSame('Three', $this->shell()['hero']['resumename']);
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $card = $this->shell($teacher)['cards'][0];
        $this->assertTrue($card['hidden']);
        $this->assertSame('Exam in May', $card['text']);
    }

    /**
     * Restricted sections say why.
     */
    public function test_restricted_section(): void {
        $rule = ['op' => '&', 'showc' => [true], 'c' => [['type' => 'date', 'd' => '>=', 't' => time() + WEEKSECS]]];
        $this->section(2, ['availability' => json_encode($rule), 'summary' => 'Hidden text']);
        $card = $this->shell()['cards'][1];
        $this->assertTrue($card['locked']);
        $this->assertNotSame('', $card['availability']);
        $this->assertSame('', $card['text']);
    }

    /**
     * People without progress: teachers and courses without completion.
     */
    public function test_untracked(): void {
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $page = $this->shell($teacher);
        $this->assertFalse($page['hero']['tracked']);
        $this->assertSame('', $page['hero']['resumeurl']);
        $this->assertSame(2, $page['cards'][0]['activities']);
        update_course((object) ['id' => $this->course->id, 'enablecompletion' => 0]);
        $this->assertFalse($this->shell()['hero']['tracked']);
    }

    /**
     * Pictures in descriptions.
     *
     * @return array
     */
    public static function summaries(): array {
        return [
            'none' => ['<p>Text</p>', ''],
            'uploaded' => [
                '<p>A</p><img alt="x" src="@@PLUGINFILE@@/a%20b.jpg"><img src="https://example.com/2.jpg">',
                'a%20b.jpg',
            ],
            'from another site' => ["<img src='https://example.com/1.jpg?a=1&amp;b=2'>", 'https://example.com/1.jpg?a=1&b=2'],
            'script' => ['<img src="javascript:alert(1)">', ''],
            'data' => ['<img src="data:image/svg+xml;base64,AAAA">', ''],
            'without address' => ['<img alt="x">', ''],
        ];
    }

    /**
     * The first picture of the description becomes the cover.
     *
     * @dataProvider summaries
     * @param string $summary
     * @param string $end
     */
    public function test_cover(string $summary, string $end): void {
        $this->section(1, ['summary' => $summary, 'summaryformat' => FORMAT_HTML]);
        $cover = $this->shell()['cards'][0]['cover'];
        $end === '' ? $this->assertSame('', $cover) : $this->assertStringEndsWith($end, $cover);
    }

    /**
     * New pictures of a gallery appear on the card, as far as the person may see them.
     */
    public function test_strip(): void {
        $this->assertSame([], $this->shell()['cards'][2]['strip']);
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_lumina');
        $gallery = $generator->create_instance(['course' => $this->course->id, 'section' => 3]);
        foreach (['A', 'B', 'C', 'D'] as $title) {
            $generator->create_item(['luminaid' => $gallery->id, 'userid' => $this->student->id, 'title' => $title]);
        }
        $other = $this->getDataGenerator()->create_and_enrol($this->course);
        $generator->create_item(['luminaid' => $gallery->id, 'userid' => $other->id, 'title' => 'Waiting', 'status' => 0]);
        $this->assertSame(['D', 'C', 'B'], array_column($this->shell()['cards'][2]['strip'], 'alt'));
        $role = $this->get_role('student');
        assign_capability('mod/lumina:view', CAP_PROHIBIT, $role, \core\context\module::instance($gallery->cmid)->id);
        $this->assertSame([], $this->shell()['cards'][2]['strip']);
        unassign_capability('mod/lumina:view', $role, \core\context\module::instance($gallery->cmid)->id);
        course_get_format($this->course->id)->update_course_format_options(['showstrip' => 0]);
        $this->assertSame([], $this->shell()['cards'][2]['strip']);
    }

    /**
     * Id of a role.
     *
     * @param string $name
     * @return int
     */
    private function get_role(string $name): int {
        global $DB;
        return (int) $DB->get_field('role', 'id', ['shortname' => $name], MUST_EXIST);
    }

    /**
     * Video, picture for the video, and what is shown without files.
     */
    public function test_banner(): void {
        $banner = new banner(get_course($this->course->id));
        $this->assertSame(['video' => '', 'type' => '', 'picture' => ''], $banner->export());
        $add = function (string $area, string $name): void {
            get_file_storage()->create_file_from_string([
                'contextid' => \core\context\course::instance($this->course->id)->id,
                'component' => 'format_lumina',
                'filearea' => $area,
                'itemid' => 0,
                'filepath' => '/',
                'filename' => $name,
            ], 'x');
        };
        $add(banner::POSTER, 'still.jpg');
        $this->assertStringContainsString('still.jpg', $banner->export()['picture']);
        $add(banner::MEDIA, 'loop.mp4');
        $export = $banner->export();
        $this->assertStringContainsString('loop.mp4', $export['video']);
        $this->assertSame('video/mp4', $export['type']);
        $this->assertStringContainsString('still.jpg', $export['picture']);
    }

    /**
     * The page is drawn for viewing and for editing.
     */
    public function test_render(): void {
        global $PAGE, $USER;
        $this->section(1, ['name' => 'A & <i>B</i>']);
        foreach (['student' => false, 'editingteacher' => true] as $role => $editing) {
            $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, $role));
            $USER->editing = $editing;
            $PAGE = new \moodle_page();
            $PAGE->set_course(get_course($this->course->id));
            $PAGE->set_url('/course/view.php', ['id' => $this->course->id]);
            \core_courseformat\base::reset_course_cache($this->course->id);
            $format = course_get_format($this->course->id);
            $class = $format->get_output_classname('content');
            $html = $PAGE->get_renderer('format_lumina')->render(new $class($format));
            $this->assertSame(!$editing, str_contains($html, 'flumina-card '));
            $this->assertSame($editing, str_contains($html, 'banner.php'));
            if (!$editing) {
                // The editor of the core escapes some labels twice, in every format.
                $this->assertStringNotContainsString('&amp;amp;', $html);
            }
        }
    }

    /**
     * Texts of teachers, and what people read on the page.
     *
     * @return array
     */
    public static function lines(): array {
        return [
            'statistics' => ['Significant if p<0.05 & n>30', 'Significant if p<0.05 & n>30'],
            'heart' => ['We <3 light', 'We <3 light'],
            'tags' => ['See <b>more</b><script>alert(1)</script>', 'See morealert(1)'],
            'quotes' => ["Ann's \"first\" course", "Ann's \"first\" course"],
            'zero' => ['0', '0'],
        ];
    }

    /**
     * The sentence of the banner and the descriptions are shown whole, without tags.
     *
     * @dataProvider lines
     * @param string $text
     * @param string $shown
     */
    public function test_lines(string $text, string $shown): void {
        update_course((object) ['id' => $this->course->id, 'tagline' => $text]);
        $this->assertSame($shown, $this->shell()['hero']['tagline']);
        // The editor writes "<" as an entity.
        $html = '<p>' . str_replace('<', '&lt;', $shown) . '</p>';
        update_course((object) ['id' => $this->course->id, 'tagline' => '', 'summary' => $html, 'summaryformat' => FORMAT_HTML]);
        $this->section(1, ['summary' => $html, 'summaryformat' => FORMAT_HTML]);
        $page = $this->shell();
        $this->assertSame([$shown, $shown], [$page['hero']['tagline'], $page['cards'][0]['text']]);
    }

    /**
     * Texts in two languages are shown in the language of the reader.
     */
    public function test_languages(): void {
        filter_set_global_state('multilang', TEXTFILTER_ON);
        filter_set_applies_to_strings('multilang', true);
        $text = '<span lang="en" class="multilang">See p<0.05</span><span lang="de" class="multilang">Sehen</span>';
        update_course((object) ['id' => $this->course->id, 'tagline' => $text]);
        $this->assertSame('See p<0.05', $this->shell()['hero']['tagline']);
    }

    /**
     * Cards show from a gallery what this learner would see there: no other group, no name of a blind exhibition.
     */
    public function test_strip_readers(): void {
        $data = $this->getDataGenerator();
        $generator = $data->get_plugin_generator('mod_lumina');
        $gallery = $generator->create_instance(['course' => $this->course->id, 'section' => 3, 'groupmode' => SEPARATEGROUPS]);
        $other = $data->create_and_enrol($this->course, 'student', ['lastname' => 'Brindlewood']);
        foreach (['Mine' => $this->student, 'Theirs' => $other] as $title => $person) {
            groups_add_member($data->create_group(['courseid' => $this->course->id])->id, $person->id);
            $generator->create_item(['luminaid' => $gallery->id, 'userid' => $person->id, 'title' => $title]);
        }
        $this->assertSame(['Mine'], array_column($this->shell()['cards'][2]['strip'], 'alt'));
        $this->assertSame(['Theirs'], array_column($this->shell($other)['cards'][2]['strip'], 'alt'));
        $this->assertSame([], $this->shell($data->create_and_enrol($this->course))['cards'][2]['strip']);
        $blind = $generator->create_instance(['course' => $this->course->id, 'section' => 4, 'mode' => 'blind']);
        $generator->create_item(['luminaid' => $blind->id, 'userid' => $other->id, 'title' => 'Quiet']);
        $strip = $this->shell()['cards'][3]['strip'];
        $this->assertCount(1, $strip);
        $this->assertStringNotContainsString('Brindlewood', json_encode($strip));
        // A hidden gallery in an open section, and a closed section.
        set_coursemodule_visible($gallery->cmid, 0);
        course_get_format($this->course->id)->update_course_format_options(['hiddensections' => 0]);
        $this->section(4, ['visible' => 0]);
        $cards = $this->shell()['cards'];
        $this->assertSame([[], [], true], [$cards[2]['strip'], $cards[3]['strip'], $cards[3]['locked']]);
    }

    /**
     * A full course needs the same number of queries for its activities as a small one.
     */
    public function test_many_activities(): void {
        global $DB;
        $reads = [];
        foreach ([0, 40] as $more) {
            for ($i = 0; $i < $more; $i++) {
                $this->getDataGenerator()->create_module('page', [
                    'course' => $this->course->id,
                    'section' => 1 + $i % 4,
                    'completion' => COMPLETION_TRACKING_MANUAL,
                ]);
            }
            $this->shell();
            $before = $DB->perf_get_reads();
            $total = $this->shell()['hero']['total'];
            $reads[] = $DB->perf_get_reads() - $before;
        }
        $this->assertSame(43, $total);
        $this->assertLessThanOrEqual($reads[0] + 2, $reads[1]);
    }
}
