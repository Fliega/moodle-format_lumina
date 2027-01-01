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

namespace format_lumina;

/**
 * Tests of the settings, section names, files and copies.
 *
 * @package    format_lumina
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \format_lumina
 * @covers \backup_format_lumina_plugin
 * @covers \restore_format_lumina_plugin
 * @covers \format_lumina\privacy\provider
 */
final class format_lumina_test extends \advanced_testcase {
    /**
     * Creates a course in this format.
     *
     * @param array $settings
     * @return \stdClass
     */
    private function course(array $settings = []): \stdClass {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->libdir . '/external/externallib.php');
        $this->resetAfterTest();
        $settings += ['format' => 'lumina', 'numsections' => 2];
        return $this->getDataGenerator()->create_course($settings, ['createsections' => true]);
    }

    /**
     * Names of sections.
     */
    public function test_names(): void {
        $course = $this->course();
        $format = course_get_format($course);
        $this->assertSame('General', $format->get_section_name(0));
        $this->assertSame('Module 2', $format->get_section_name(2));
        $this->setAdminUser();
        $id = $format->get_section(2)->id;
        $value = \core_external\external_api::clean_returnvalue(
            \core_external::update_inplace_editable_returns(),
            \core_external::update_inplace_editable('format_lumina', 'sectionname', $id, 'A & B')
        );
        $this->assertSame('A & B', $value['value']);
        $this->assertSame('A &amp; B', course_get_format($course->id)->get_section_name(2));
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));
        $this->expectException(\moodle_exception::class);
        \core_external::update_inplace_editable('format_lumina', 'sectionname', $id, 'Hacked');
    }

    /**
     * Settings are cut, and kept when the course is saved without them.
     */
    public function test_settings(): void {
        $course = $this->course(['tagline' => '  See more  ', 'hiddensections' => 0]);
        $this->assertSame('See more', course_get_format($course)->get_course()->tagline);
        update_course((object) ['id' => $course->id, 'tagline' => str_repeat('x', 300)]);
        $options = course_get_format($course->id)->get_config_for_external();
        $this->assertSame(200, strlen($options['tagline']));
        $this->assertEquals(0, $options['hiddensections']);
        $this->assertSame(COURSE_DISPLAY_MULTIPAGE, course_get_format($course->id)->get_course_display());
    }

    /**
     * A course can change to this format and back, with its sections.
     */
    public function test_switch(): void {
        global $DB;
        $course = $this->course(['format' => 'topics', 'hiddensections' => 0]);
        update_course((object) ['id' => $course->id, 'format' => 'lumina']);
        $this->assertEquals(0, course_get_format($course->id)->get_format_options()['hiddensections']);
        update_course((object) ['id' => $course->id, 'format' => 'topics']);
        $this->assertEquals(3, $DB->count_records('course_sections', ['course' => $course->id]));
    }

    /**
     * Only files of the banner are sent.
     */
    public function test_pluginfile(): void {
        $course = $this->course();
        $context = \core\context\course::instance($course->id);
        $this->setAdminUser();
        $wrong = [['other', [0, 'a.jpg']], ['media', [0, 'missing.jpg']], ['media', ['a.jpg']], ['media', [5, 'a.jpg']]];
        foreach ($wrong as [$area, $args]) {
            $this->assertFalse(format_lumina_pluginfile($course, null, $context, $area, $args, false));
        }
        $system = \core\context\system::instance();
        $this->assertFalse(format_lumina_pluginfile($course, null, $system, 'media', [0, 'a.jpg'], false));
    }

    /**
     * The address of the banner helps nobody into a course that is closed for them.
     */
    public function test_pluginfile_access(): void {
        $data = $this->getDataGenerator();
        $open = $this->course();
        $context = \core\context\course::instance($open->id);
        foreach ([$data->create_user(), guest_user()] as $user) {
            $this->setUser($user);
            try {
                format_lumina_pluginfile($open, null, $context, 'media', [0, 'missing.jpg'], false);
                $this->fail('The course was open.');
            } catch (\moodle_exception $error) {
                $this->assertContains($error->errorcode, ['redirecterrordetected', 'requireloginerror', 'unsupportedredirect']);
            }
        }
        $this->setUser($data->create_and_enrol($open));
        $this->assertFalse(format_lumina_pluginfile($open, null, $context, 'media', [0, 'missing.jpg'], false));
    }

    /**
     * The banner and the settings go into a copy of the course. A course that has a banner keeps it.
     */
    public function test_backup(): void {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $course = $this->course(['tagline' => 'See more']);
        $this->setAdminUser();
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $file = fn(int $id, string $content) => get_file_storage()->create_file_from_string([
            'contextid' => \core\context\course::instance($id)->id,
            'component' => 'format_lumina',
            'filearea' => 'media',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'banner.jpg',
        ], $content);
        $file($course->id, 'first');
        $empty = $this->course();
        $full = $this->course();
        $file($full->id, 'second');
        foreach ([[$empty, 'first'], [$full, 'second']] as [$target, $expected]) {
            $backup = new \backup_controller(
                \backup::TYPE_1COURSE,
                $course->id,
                \backup::FORMAT_MOODLE,
                \backup::INTERACTIVE_NO,
                \backup::MODE_IMPORT,
                $USER->id
            );
            $id = $backup->get_backupid();
            $backup->execute_plan();
            $backup->destroy();
            $restore = new \restore_controller(
                $id,
                $target->id,
                \backup::INTERACTIVE_NO,
                \backup::MODE_IMPORT,
                $USER->id,
                \backup::TARGET_EXISTING_ADDING
            );
            $restore->get_plan()->get_setting('overwrite_conf')->set_value(true);
            $this->assertTrue($restore->execute_precheck());
            $restore->execute_plan();
            $restore->destroy();
            $context = \core\context\course::instance($target->id);
            $found = get_file_storage()->get_area_files($context->id, 'format_lumina', 'media', 0, 'id', false);
            $this->assertCount(1, $found);
            $this->assertSame($expected, reset($found)->get_content());
        }
    }

    /**
     * No personal data.
     */
    public function test_privacy(): void {
        $this->assertTrue(get_string_manager()->string_exists(privacy\provider::get_reason(), 'format_lumina'));
    }
}
