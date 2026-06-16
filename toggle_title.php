<?php
require_once(__DIR__ . '/../../config.php');

$courseid   = required_param('course', PARAM_INT);
$sectionnum = required_param('section', PARAM_INT);

require_login($courseid);
require_sesskey();

$context = context_course::instance($courseid);
require_capability('moodle/course:sectionvisibility', $context);

if ($sectionnum < 1) {
    throw new moodle_exception('invalidparameter', 'error');
}

// Make sure the section exists.
$DB->get_record('course_sections',
    ['course' => $courseid, 'section' => $sectionnum], 'id', MUST_EXIST);

$existing = $DB->get_record('local_hides0_section_opts',
    ['courseid' => $courseid, 'sectionnum' => $sectionnum]);

if ($existing) {
    $existing->hidetitle = $existing->hidetitle ? 0 : 1;
    $existing->timemodified = time();
    $DB->update_record('local_hides0_section_opts', $existing);
} else {
    $DB->insert_record('local_hides0_section_opts', (object)[
        'courseid'     => $courseid,
        'sectionnum'   => $sectionnum,
        'hidetitle'    => 1,
        'timemodified' => time(),
    ]);
}

rebuild_course_cache($courseid, true);

// Redirect back to the section view (or course if no section param in referer).
$ref = optional_param('returnto', '', PARAM_LOCALURL);
if ($ref) {
    redirect(new moodle_url($ref));
}
redirect(new moodle_url('/course/view.php', ['id' => $courseid, 'section' => $sectionnum]));
