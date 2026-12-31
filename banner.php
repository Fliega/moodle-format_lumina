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
 * Form for the picture or video of the banner.
 *
 * @package    format_lumina
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../../config.php');

use format_lumina\form\banner_form;
use format_lumina\local\banner;

$courseid = required_param('id', PARAM_INT);
$course = get_course($courseid);
require_login($course);
$context = \core\context\course::instance($courseid);
require_capability('moodle/course:update', $context);
$back = new \core\url('/course/view.php', ['id' => $courseid]);
if ($course->format !== 'lumina') {
    redirect($back);
}

$title = get_string('changebanner', 'format_lumina');
$PAGE->set_url('/course/format/lumina/banner.php', ['id' => $courseid]);
$PAGE->set_pagelayout('admin');
$PAGE->set_title($title);
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));
$PAGE->navbar->add($title);

$banner = new banner($course);
$form = new banner_form($PAGE->url->out(false), ['maxbytes' => $course->maxbytes]);
$form->set_data($banner->prepare_form());
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    $banner->save($data);
    redirect($back, get_string('bannersaved', 'format_lumina'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
$form->display();
echo $OUTPUT->footer();
