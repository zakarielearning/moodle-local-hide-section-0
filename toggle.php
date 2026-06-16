<?php
require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/course/lib.php');

$courseid = required_param('course', PARAM_INT);

require_login($courseid);
require_sesskey();

$context = context_course::instance($courseid);
require_capability('moodle/course:sectionvisibility', $context);

$section = $DB->get_record('course_sections',
    ['course' => $courseid, 'section' => 0], '*', MUST_EXIST);

$newvis = $section->visible ? 0 : 1;

// Use the core helper so visibility cascades to the activities/resources in the
// section (course_modules). Writing course_sections.visible directly would leave
// the modules reachable by direct URL even while the section appears hidden.
set_section_visible($courseid, 0, $newvis);

rebuild_course_cache($courseid, true);

redirect(new moodle_url('/course/view.php', ['id' => $courseid]));
