<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Inject JS/CSS into course view pages for the local_hides0 plugin.
 *
 * Features:
 * 1. Adds Hide/Show item to section 0 kebab menu (editing mode).
 * 2. Shows "Hidden from students" badge on section 0 in admin non-editing view.
 * 3. Hides section 0 entirely in student view when visible=0.
 * 4. Adds "Cacher le titre" item to each section's kebab (editing mode).
 * 5. Hides the section title in single-section student/admin view when flag is set.
 */
function local_hides0_before_footer() {
    global $PAGE, $DB, $COURSE;

    if (!isloggedin() || isguestuser()) {
        return '';
    }

    // Determine course ID.
    $courseid = 0;
    if (!empty($PAGE->course) && $PAGE->course->id != SITEID) {
        $courseid = (int)$PAGE->course->id;
    } else if (!empty($COURSE) && $COURSE->id != SITEID) {
        $courseid = (int)$COURSE->id;
    } else {
        $idparam = optional_param('id', 0, PARAM_INT);
        if ($idparam > 0 && strpos($PAGE->pagetype ?? '', 'course-view') === 0) {
            $courseid = $idparam;
        }
    }

    if (!$courseid) {
        return '';
    }
    if (strpos($PAGE->pagetype ?? '', 'course-view') !== 0) {
        return '';
    }

    $context = context_course::instance($courseid);
    $caneditvisibility = has_capability('moodle/course:sectionvisibility', $context);
    $canviewhidden = has_capability('moodle/course:viewhiddensections', $context);
    $editing = $PAGE->user_is_editing();
    $sectionparam = optional_param('section', 0, PARAM_INT);

    $section0 = $DB->get_record('course_sections',
        ['course' => $courseid, 'section' => 0], 'id, visible');

    $out = '';

    // ============================================================
    // 1. SECTION 0 — hide entirely for students when visible=0.
    // ============================================================
    if ($section0 && !$section0->visible && !$canviewhidden) {
        $out .= '<style>#section-0,li#section-0,.generalsection-container,.first-section-li{display:none !important;}</style>';
    }

    // ============================================================
    // 2. SECTION 0 — badge "Hidden from students" in non-editing admin view.
    // ============================================================
    if ($section0 && !$section0->visible && $canviewhidden && !$editing) {
        $label = addslashes(get_string('hiddenfromstudents'));
        $out .= <<<HTML
<script>
(function(){
    if (window.__local_hides0_badge) return;
    window.__local_hides0_badge = true;
    function inject(){
        var s0 = document.getElementById('section-0')
              || document.querySelector('[data-sectionid="0"], li.section.main:first-child, .generalsection-container');
        if (!s0 || s0.querySelector('.hides0-badge')) return;
        var title = s0.querySelector('.sectionname, .section-name, h3.format-cards-section-title, .course-section-header, h2, h3, .sectiontitle');
        if (!title) title = s0.firstElementChild;
        if (!title) return;
        var badge = document.createElement('span');
        badge.className = 'badge rounded-pill bg-secondary text-dark hides0-badge ms-2';
        badge.style.cssText = 'vertical-align:middle;font-size:12px;font-weight:600;padding:4px 10px;';
        badge.innerHTML = '<i class="icon fa fa-eye-slash fa-fw" aria-hidden="true" style="margin-right:4px;"></i>$label';
        title.appendChild(badge);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', inject);
    else inject();
    setTimeout(inject, 300); setTimeout(inject, 1000);
})();
</script>
HTML;
    }

    // ============================================================
    // 3. SINGLE-SECTION VIEW — hide section title if flag set.
    // ============================================================
    if ($sectionparam > 0) {
        $opt = $DB->get_record('local_hides0_section_opts',
            ['courseid' => $courseid, 'sectionnum' => $sectionparam], 'id, hidetitle');
        $sectioncurrent = $DB->get_record('course_sections',
            ['course' => $courseid, 'section' => $sectionparam], 'id, visible');
        $sectionishidden = ($sectioncurrent && !$sectioncurrent->visible);

        // Hide the duplicate native "Caché" badge that Remui renders in .section_availability
        // (it's already shown next to the section title).
        if ($sectionishidden && $canviewhidden) {
            $out .= '<style>.single-section .section_availability,.path-course-view .section_availability{display:none !important;}</style>';
        }

        // Skip our title badge if the whole section is already hidden.
        if ($opt && $opt->hidetitle && !$sectionishidden) {
            $sn = (int)$sectionparam;

            // STUDENT view : hide the title visually.
            if (!$canviewhidden) {
                $out .= '<style>'
                    . '#section-' . $sn . ' h2.section-title,'
                    . '#section-' . $sn . ' h2.sectionheading,'
                    . '#section-' . $sn . ' h3.section-title,'
                    . '#section-' . $sn . ' .sectionname,'
                    . '#section-' . $sn . ' h2.sectiontitle,'
                    . '#section-' . $sn . ' h3.sectiontitle,'
                    . '#section-' . $sn . ' [data-for="section_title"] h2,'
                    . '#section-' . $sn . ' [data-for="section_title"] h3,'
                    . '#section-' . $sn . ' .course-section-header h2,'
                    . '#section-' . $sn . ' .course-section-header h3,'
                    . '.single-section h2.section-title,'
                    . '.single-section h2.sectionheading,'
                    . '.single-section .section-title,'
                    . '.single-section .sectionname,'
                    . '.single-section h2.sectiontitle,'
                    . '.single-section .course-section-header h2,'
                    . '.single-section .course-section-header h3'
                    . '{display:none !important;}</style>';
            } else {
                // ADMIN view (editing or not) : show title with "Title hidden from students" badge.
                $label = addslashes('Titre caché pour les étudiants');
                $out .= <<<HTML
<script>
(function(){
    if (window.__local_hides0_title_badge_$sn) return;
    window.__local_hides0_title_badge_$sn = true;
    function inject() {
        var s = document.getElementById('section-$sn')
              || document.querySelector('.single-section');
        if (!s || s.querySelector('.hides0-title-badge')) return;
        var title = s.querySelector('h2.section-title, h2.sectionheading, h3.section-title, .sectionname, h2.sectiontitle, h3.sectiontitle, [data-for="section_title"] h2, [data-for="section_title"] h3, .course-section-header h2, .course-section-header h3');
        if (!title) return;
        var badge = document.createElement('span');
        badge.className = 'badge rounded-pill bg-secondary text-dark hides0-title-badge ms-2';
        badge.style.cssText = 'vertical-align:middle;font-size:12px;font-weight:600;padding:4px 10px;';
        badge.innerHTML = '<i class="icon fa fa-eye-slash fa-fw" aria-hidden="true" style="margin-right:4px;"></i>$label';
        title.appendChild(badge);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', inject);
    else inject();
    setTimeout(inject, 300); setTimeout(inject, 1000);
})();
</script>
HTML;
            }
        }
    }

    // ============================================================
    // 4. EDITING MODE — inject toggle buttons in section kebabs.
    // ============================================================
    if (!$editing || !$caneditvisibility) {
        return $out;
    }

    if (!$section0) {
        return $out;
    }

    // Load per-section title-hide flags.
    $flags = $DB->get_records_menu('local_hides0_section_opts',
        ['courseid' => $courseid], '', 'sectionnum,hidetitle');
    $flagsjson = json_encode($flags ?: new stdClass());

    $sesskey       = sesskey();
    $isvisible     = (int)$section0->visible;
    $labelhide     = addslashes(get_string('hide'));
    $labelshow     = addslashes(get_string('show'));
    $labelhidet    = 'Cacher le titre dans la section';
    $labelshowt    = 'Afficher le titre dans la section';
    $toggleurl     = (new moodle_url('/local/hides0/toggle.php'))->out(false);
    $toggletitleurl = (new moodle_url('/local/hides0/toggle_title.php'))->out(false);

    $out .= <<<HTML
<script>
(function() {
    if (window.__local_hides0_init) return;
    window.__local_hides0_init = true;

    var courseid    = $courseid;
    var sesskey     = '$sesskey';
    var currentVisible = $isvisible;
    var labelHide   = '$labelhide';
    var labelShow   = '$labelshow';
    var labelHideT  = '$labelhidet';
    var labelShowT  = '$labelshowt';
    var toggleUrl   = '$toggleurl';
    var toggleTitleUrl = '$toggletitleurl';
    var sectionFlags = $flagsjson;

    function buildItemSection0(menu) {
        if (menu.querySelector('.hides0-action')) return;
        var label = currentVisible ? labelHide : labelShow;
        var icon  = currentVisible ? 'fa-eye-slash' : 'fa-eye';
        var href  = toggleUrl + '?course=' + courseid + '&sesskey=' + sesskey;
        var a = document.createElement('a');
        a.className = 'dropdown-item hides0-action';
        a.setAttribute('role', 'menuitem');
        a.href = href;
        a.innerHTML = '<i class="icon fa ' + icon + ' fa-fw" aria-hidden="true"></i>' + label;
        menu.appendChild(a);
    }

    function buildItemTitle(menu, sectionnum) {
        if (menu.querySelector('.hides0-title-action')) return;
        var isHidden = sectionFlags[sectionnum] == 1;
        var label = isHidden ? labelShowT : labelHideT;
        var icon  = isHidden ? 'fa-heading' : 'fa-heading';
        var href  = toggleTitleUrl + '?course=' + courseid + '&section=' + sectionnum + '&sesskey=' + sesskey;
        var a = document.createElement('a');
        a.className = 'dropdown-item hides0-title-action';
        a.setAttribute('role', 'menuitem');
        a.href = href;
        a.innerHTML = '<i class="icon fa ' + icon + ' fa-fw" aria-hidden="true" style="text-decoration:' + (isHidden ? 'none' : 'line-through') + ';"></i>' + label;
        menu.appendChild(a);
    }

    function injectIntoSection(sectionEl) {
        var idMatch = (sectionEl.id || '').match(/section-(\d+)/);
        if (!idMatch) return;
        var sectionnum = parseInt(idMatch[1], 10);
        var menus = sectionEl.querySelectorAll('.dropdown-menu');
        menus.forEach(function(menu) {
            var isOpen = menu.classList.contains('show')
                || menu.getAttribute('aria-hidden') === 'false'
                || window.getComputedStyle(menu).display !== 'none';
            if (!isOpen) return;
            if (sectionnum === 0) {
                buildItemSection0(menu);
            } else {
                buildItemTitle(menu, sectionnum);
            }
        });
    }

    function tryInjectAll() {
        var sections = document.querySelectorAll('[id^="section-"]');
        sections.forEach(injectIntoSection);
    }

    function init() {
        tryInjectAll();
        document.addEventListener('click', function(e) {
            var target = e.target.closest('[id^="section-"] [data-toggle="dropdown"], [id^="section-"] .dropdown-toggle, [id^="section-"] [data-bs-toggle="dropdown"]');
            if (!target) return;
            setTimeout(tryInjectAll, 60);
            setTimeout(tryInjectAll, 200);
        }, true);
        if (typeof MutationObserver !== 'undefined') {
            var obs = new MutationObserver(function() { tryInjectAll(); });
            var courseContent = document.querySelector('.course-content, .course-view, #region-main, body');
            if (courseContent) obs.observe(courseContent, {childList: true, subtree: true, attributes: true, attributeFilter: ['class','style','aria-hidden']});
        }
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
</script>
HTML;

    return $out;
}
