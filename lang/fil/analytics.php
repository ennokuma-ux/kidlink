<?php

return [

    // Page titles
    'title_admin' => 'Analytics ng Sistema',
    'page_title_admin' => 'Analytics ng Sistema',

    // Filters
    'section' => 'Seksyon',
    'all_sections' => 'Lahat ng seksyon',
    'student' => 'Estudyante',
    'all_students' => 'Lahat ng estudyante',
    'search_students' => 'Maghanap ng estudyante...',
    'no_matching_students' => 'Walang nahanap na estudyante',
    'sort_label' => 'Ayusin ang mga estudyante ayon sa',
    'sort_section' => 'Seksyon, pagkatapos pangalan',
    'sort_name' => 'Pangalan (A-Z)',
    'sort_performance' => 'Mga nangangailangan ng pansin muna',
    'sort_rank' => 'I-rank ayon sa accuracy',
    'apply' => 'Ilapat',
    'clear' => 'Burahin',
    'sections_label' => 'Mga Seksyon',
    'selected_blurb' => 'Ang bawat figure sa pahinang ito ay para kay',
    'alone' => 'mag-isa.',
    'show_cohort' => 'Ipakita muli ang buong cohort',
    'show_centre' => 'Ipakita muli ang buong centre',
    'showing_assigned' => 'Ipinapakita ang :shown sa :total na nakatalagang estudyante.',
    'showing_enrolments' => 'Ipinapakita ang :shown sa :total na aktibong enrolment.',

    // Narrative headings
    'heading_student_summary' => 'Buod ng Estudyante',
    'heading_cohort_summary' => 'Buod ng Cohort',
    'heading_student_overview' => 'Overview ng Estudyante',
    'heading_system_overview' => 'Overview ng Sistema',

    // Plural marker words
    'year_word' => 'taon',
    'game_level_word' => 'na lebel ng laro',
    'absence_word' => 'na pagliban',
    'arrival_word' => 'na late na pagdating',
    'student_word' => 'na estudyante',
    'active_word' => 'aktibo',
    'teacher_word' => 'na CDW',
    'admin_word' => 'na super admin',
    'point_word' => 'na puntos',

    // Attendance clauses
    'attclause_none' => 'at walang recorded na pagliban.',
    'attclause_abs' => 'na may :abs :absencesword.',
    'attclause_both' => 'na may :abs :absencesword at :late :arrivalsword.',

    // Narrative sentences
    'student_narr' => ':name (:section, :age :ageword) ay nakakumpleto ng :games :gamelevels na may average accuracy na :pct%, nakakuha ng :points na puntos. Ang attendance ay nasa :rate%',
    'cohort_head' => 'Ang pangkat na ito ng :students :studword (:active :actword) ay nakakumpleto ng :games :gamelevels na may average accuracy na :pct%. Ang attendance ay nasa :rate%',
    'cohort_interventions' => ':count na estudyante ang nangangailangan ng interbensyon dahil hindi kumpirmado ang attendance o may paksa na walang recorded na score',
    'cohort_recommended' => ':count na estudyante ang mababa sa mga inaasahang antas',
    'cohort_none' => 'Walang estudyanteng nangangailangan ng interbensyon sa kasalukuyan.',
    'no_records_yet' => 'Wala pang record ang estudyanteng ito.',
    'no_students_yet' => 'Wala pang estudyanteng nakatalaga sa iyo. Kapag may mga naka-enroll, lalabas dito ang descriptive analytics.',
    'intervention_required' => 'Kinakailangan ang interbensyon: :reasons.',
    'intervention_recommended' => 'Inirerekomenda ang interbensyon: :needs. Iminumungkahing plano: :plan',
    'no_interventions_now' => 'Walang interbensyon na kinakailangan sa kasalukuyan.',

    // Admin narratives
    'admin_student_narr' => ':name (:section, :age :ageword) ay nakakumpleto ng :games :gamelevels na may accuracy na :pct% at nakakuha ng :points :pointword, na may attendance na :rate%.',
    'system_head' => 'May :students profile ng bata ang KidLink (average na edad na :age taon), :teachers :teacherword, may :parents na rehistradong magulang at :admins :adminword. Nakakumpleto ang mga estudyante ng :levels na lebel ng laro at nakakuha ng :points :pointword, na may system-wide accuracy ng laro na :pct% at attendance na :rate%.',
    'system_lowest' => 'Ang mga estudyanteng may pinakamababang performance ay kasalukuyang may average na :pct%.',
    'system_interventions' => ':count na enrolment ang nangangailangan ng interbensyon dahil hindi kumpirmado ang attendance o may paksa na walang recorded na score',

    // Headline stats
    'stat_active_students' => 'Mga Aktibong Estudyante',
    'stat_of_enrolled' => 'sa :count na enrolled',
    'stat_avg_game_accuracy' => 'Average na Game Accuracy',
    'stat_levels_played' => ':count na levels na nilalaro',
    'stat_attendance_rate' => 'Rate ng Pagdalo',
    'stat_late_arrivals' => ':count na late na pagdating',
    'stat_points_awarded' => 'Mga Puntos na Ibinigay',
    'stat_all_time' => 'sa lahat ng panahon',
    'stat_game_levels_played' => 'Mga Level ng Laro na Nilalaro',
    'stat_avg_accuracy_suffix' => ':pct% average accuracy',
    'line_absences_late' => ':abs na pagliban, :late na late',
    'stat_age' => 'Edad',
    'stat_total_accounts' => 'Kabuuang mga Account',
    'stat_inactive' => ':count na inactive',
    'stat_overall_average' => 'Pangkalahatang Average',
    'stat_domain_mastery' => 'Pagkadalubhasa sa Domain',
    'stat_activities_scored' => 'Mga Activity na Na-score',

    // Data quality
    'dq_title' => 'Mga Pag-check ng Kalidad ng Data',
    'dq_subtitle' => 'Mga record na nangangailangan ng atensyon ng administrasyon bago mapagkatiwalaan ang pag-uulat.',
    'dq_no_teacher' => 'Mga estudyanteng walang nakatalagang CDW',
    'dq_no_parent' => 'Mga estudyanteng walang naka-link na magulang',
    'dq_inactive_users' => 'Mga inactive na user account',
    'dq_teachers_no_students' => 'Mga CDW na walang estudyante',

    // Growth
    'growth_title' => 'Paglaki ng Account ayon sa Role',
    'growth_subtitle' => 'Mga bagong account na ginawa bawat buwan sa nakalipas na 6 na buwan.',
    'centre_attendance_title' => 'Rate ng Pagdalo ng Centre',
    'centre_attendance_subtitle' => 'Porsyento ng mga attendance record na naka-mark na present, sa nakalipas na 6 na buwan.',
    'weekly_trend_title' => 'Weekly Trend ng Gameplay',
    'weekly_subtitle_short' => 'Mga level na natapos bawat linggo (bars) laban sa average accuracy (line).',
    'weekly_subtitle_long' => 'Mga level na natapos bawat linggo (bars) laban sa average accuracy (line), sa nakalipas na 8 na linggo.',
    'attendance_trend_title' => 'Trend ng Rate ng Pagdalo',
    'attendance_trend_subtitle' => 'Porsyento ng mga pang-araw-araw na attendance record na naka-mark na present, sa nakalipas na 6 na buwan.',
    'this_week_title' => 'Pagbuwag sa Linggo na Ito',
    'this_week_subtitle' => 'Pang-araw-araw na bilang ng mga present, absent at late na estudyante.',
    'game_popularity_title' => 'Popularidad ng Laro',
    'game_popularity_subtitle' => 'Mga natatanging estudyante na naglaro ng bawat laro, at ang kanilang average accuracy.',

    // Domains
    'domain_mastery_title' => 'Pagkadalubhasa sa ECCD Domain',
    'domain_mastery_subtitle_teacher' => 'Bahagi ng mga indicator na naka-mark na Achieved, :who.',
    'domain_who_name' => 'para kay :name',
    'domain_mastery_subtitle_admin' => 'Bahagi ng mga indicator na naka-mark na Achieved sa lahat ng estudyante, na naka-rank mula sa pinakamahusay hanggang sa pinakamahina.',
    'indicator_status_title' => 'Paghati ayon sa Status ng Indicator',
    'indicator_status_subtitle' => 'Bawat ECCD indicator ayon sa assessment status.',
    'domain_selection_title' => 'Pag-unlad ng ECCD bawat Estudyante',
    'domain_selection_prompt' => 'Pumili ng isang estudyante para makita ang kanilang ECCD development radar at katayuan ng indicator.',
    'domain_selection_hint' => 'Pumili ng mag-aaral mula sa listahan upang buksan ang view ng isang bata.',
    'domain_pick_title' => 'Pumili ng Bata',
    'domain_pick_subtitle' => 'Pumili ng mag-aaral para makita ang kanilang mga developmental domains.',
    'status_subtitle_parent' => 'Tapos na laban sa isinasagawa laban sa hindi pa',
    'age_dist_title' => 'Pamamahagi ng Edad',
    'age_dist_subtitle_selected' => 'Edad sa mga taon.',
    'age_dist_subtitle_cohort' => 'Mga aktibong estudyante na naka-grupo ayon sa edad sa mga taon.',

    // Game performance
    'game_perf_breakdown' => 'Detalyadong Game Performance',
    'gp_subtitle' => 'Average accuracy, kabuuang levels na sinubukan at pinakamataas na level na inabot para sa bawat isa sa limang laro.',
    'th_game' => 'Laro',
    'th_levels_played' => 'Mga Level na Nilaro',
    'th_avg_accuracy' => 'Average na Accuracy',
    'th_highest_level' => 'Pinakamataas na Level',
    'th_interpretation' => 'Interpretasyon',
    'interp_confident' => 'Kumpiyansa ang mga estudyante sa larong ito.',
    'interp_progress' => 'Maayos ang progress pero pinapayuhan ang pag-review.',
    'interp_reteach' => 'Karamihan sa mga pagsubok ay pumapalpak, ituro muli ang bahaging ito.',
    'not_started' => 'Hindi pa nagsisimula.',
    'no_game_data' => 'Wala pang data ng laro.',

    // Student comparison
    'student_comparison' => 'Paghahambing ng Estudyante',
    'sc_subtitle' => 'Average accuracy bawat laro para sa bawat estudyante.',
    'no_student_data' => 'Wala pang data ng estudyante.',

    // Recommended interventions
    'recommended_interventions' => 'Mga Inirerekomendang Interbensyon',
    'ri_subtitle' => 'Nagmula sa mga ECCD domain na mababa sa 50% at game accuracy na mababa sa 60%.',
    'needs_label' => 'Kailangan:',
    'plan_label' => 'Plano:',
    'no_interventions_needed' => 'Walang interbensyon na kailangan',
    'no_interventions_desc_teacher' => 'Natutugunan ng bawat estudyante ang mga inaasahang antas sa lahat ng domain at laro.',
    'no_interventions_desc_admin' => 'Natutugunan ng lahat ng estudyante ang mga inaasahang antas.',

    // Severity badges
    'severity_high' => 'Mataas',
    'severity_medium' => 'Katamtaman',
    'severity_low' => 'Mababa',

    // Score by category
    'score_by_category' => 'Score ayon sa Kategorya',
    'score_by_category_per_student' => 'Score ayon sa Kategorya, Bawat Estudyante',
    'category_blurb_selected' => 'Bawat kategorya ay naka-score nang mag-isa, kaya ang batang malakas sa letters at mahina sa shapes ay makikita imbes na nakatago sa loob ng isang average. Ang dash ay nangangahulugang wala pang data na na-record para sa kategoryang iyon.',
    'category_blurb_cohort' => 'Bawat kategorya ay naka-score nang mag-isa, kaya ang batang malakas sa letters at mahina sa shapes ay makikita imbes na nakatago sa loob ng isang average. Ang dash ay nangangahulugang wala pang data na na-record para sa kategoryang iyon. Pumili ng estudyante sa itaas para makita nang detalyado ang isang bata.',
    'th_section' => 'Seksyon',
    'th_game_accuracy' => 'Accuracy ng Laro',
    'th_eccd_mastery' => 'ECCD mastery',
    'th_game_avg' => 'Average ng Laro',
    'th_eccd_avg' => 'ECCD avg',
    'th_points_earned' => 'Mga puntos na nakuha',
    'th_total_pts' => 'Kabuuang pts',
    'no_points_yet' => 'Wala pang puntos',
    'legend_on_track' => 'nasa tamang direksyon',
    'legend_needs_practice' => 'kailangan ng practice',
    'legend_priority' => 'priyoridad',

    // Average by section
    'avg_score_by_section' => 'Average Score ayon sa Seksyon',
    'asbs_subtitle' => 'Ang parehong category scores, na may average bawat seksyon.',
    'th_students' => 'Mga Estudyante',
    'th_student' => 'Estudyante',
    'th_avg_game_accuracy' => 'Average accuracy ng laro',
    'th_avg_eccd_mastery' => 'Average ECCD mastery',
    'th_avg_points' => 'Average na puntos',
    'th_total_points' => 'Kabuuang puntos',

    // Exceeding & struggling
    'exceeding_struggling' => 'Sino ang Lumalampas at Sino ang Nahihirapan',
    'es_subtitle' => 'Bawat paksa: ang mga estudyanteng may :exceeding% pataas ay lumalampas, ang mga estudyanteng mababa sa :struggling% ay nahihirapan. Ipinapakita ang nangungunang 4 na pangalan sa bawat column.',
    'th_topic' => 'Paksa',
    'th_type' => 'Uri',
    'th_learners' => 'Mga Mag-aaral',
    'th_cohort_avg' => 'Average ng Cohort',
    'th_exceeding' => 'Lumalampas',
    'th_struggling' => 'Nahihirapan',
    'no_scores_recorded' => 'Wala pang na-record na score sa laro, ECCD o activity.',

    // Activity performance
    'activity_performance' => 'Performance ng Activity',
    'ap_subtitle' => 'Average activity score ayon sa uri sa lahat ng na-record na participasyon.',

    // Level progression
    'level_progress_map' => 'Mapa ng Progreso ng mga Level',
    'lpm_subtitle_selected' => 'Aling mga level ang inabot ni :name sa bawat laro.',
    'lpm_subtitle_cohort' => 'Bilang ng mga natatanging estudyante na umabot sa bawat level.',

    // Admin tables
    'teacher_caseload' => 'Caseload ng Child Development Worker (CDW)',
    'tc_subtitle' => 'Bilang ng estudyante, dami ng gameplay at mga na-assess na resulta bawat CDW.',
    'th_teacher' => 'Child Development Worker (CDW)',
    'th_active' => 'Aktibo',
    'th_eccd_achieved' => 'ECCD na Achieved',
    'th_rating' => 'Rating',
    'top_performing' => 'Mga Pinakamahusay na Estudyante',
    'tp_subtitle' => 'Pinakamataas na average game accuracy sa buong sistema, na may hiwalay na score bawat laro.',
    'th_avg' => 'Avg',
    'th_points' => 'Puntos',
    'th_plays' => 'Laro',
    'needing_support' => 'Mga Estudyanteng Nangangailangan ng Suporta',
    'rs_subtitle' => 'Pinakamababang average game accuracy sa buong sistema, na may hiwalay na score bawat laro.',
    'centre_interventions' => 'Mga Interbensyon sa Buong Centre',
    'ci_subtitle' => 'Mga estudyanteng may ECCD domain na mababa sa 50% o game accuracy na mababa sa 60%.',
    'students_per_class' => 'Mga Estudyante bawat Klase',
    'spc_subtitle' => 'Bilang ng enrolment na naka-grupo ayon sa nakatalagang klase.',
    'unassigned' => 'Walang nakatalaga',
    'no_enrolments_yet' => 'Wala pang enrolment.',
    'no_teacher_accounts' => 'Wala pang Child Development Worker (CDW) account.',
    'describe_excellent' => 'Napakahusay',
    'describe_good' => 'Mabuti',
    'describe_fair' => 'Katamtaman',
    'describe_needs_work' => 'Kailangan pa ng pag-unlad',
    'describe_critical' => 'Kritikal',

    // Parent page
    'analytics_title_for' => 'Analytics ni :name',
    'analytics_subtitle' => 'Deskriptibong overview ng mga score, development, laro at pagdalo',
    'score_trend' => 'Trend ng Score',
    'recorded_days' => ':count na recorded na araw',
    'no_game_scores' => 'Wala pang na-record na score sa laro',
    'developmental_domains' => 'Mga Developmental Domain',
    'indicators_assessed' => ':count na indicator na na-assess',
    'no_indicators_assessed' => 'Wala pang na-assess na developmental indicator',
    'no_indicators_assessed_short' => 'Wala pang na-assess na indicator',
    'area_performance' => 'Performance ng Area',
    'area_subtitle' => 'Average score ayon sa activity area',
    'no_activity_scores' => 'Wala pang activity score',
    'game_performance' => 'Game Performance',
    'sessions_played' => ':count na session na nilaro',
    'no_games_played' => 'Wala pang nilalaro',
    'attendance_trend' => 'Trend ng Pagdalo',
    'last_8_weeks' => 'Huling 8 linggo',
    'no_attendance_recent' => 'Walang na-record na pagdalo sa huling 8 linggo',
    'insights' => 'Mga Insight',
    'no_data_recorded' => 'Wala pang na-record na data.',
    'insight_mastery_high' => 'Na-master na ni :name ang :pct% ng mga nasuring indicator ng pag-unlad, magaling ang pangkalahatang progreso.',
    'insight_mastery_some' => ':pct% ng mga nasuring indicator ng pag-unlad ang may markang Achieved. May :count indicator sa rekord.',
    'insight_strongest' => 'Pinakamalakas na domain: :domain (:pct% achieved).',
    'insight_weakest' => 'Domain na kailangan pa ng pagsasanay: :domain (:pct% achieved).',
    'insight_best_area' => 'Pinakamahusay na aktibidad: :area sa :pct%.',
    'insight_focus_area' => 'Aktibidad na dapat pagtuunan: :area sa :pct%.',
    'insight_attendance_low' => 'Ang pagdalo ay :rate% sa :days araw na naitala, mas mababa sa target na 85%.',
    'insight_attendance_ok' => 'Maayos ang pagdalo sa :rate% sa :days araw na naitala.',
    'insight_no_games' => 'Wala pang naitalang sesyon ng laro, maglaro upang makapagsimula ng trend ng iskor.',

    // Chart labels
    'chart_present_rate' => 'Rate ng present %',
    'chart_present' => 'Presente',
    'chart_absent' => 'Lumiban',
    'chart_late' => 'Nahuli',
    'chart_achieved' => 'Achieved %',
    'chart_students' => 'Estudyante',
    'chart_levels_played' => 'Mga level na nilalaro',
    'chart_avg_accuracy' => 'Average accuracy %',
    'chart_levels' => 'Mga Level',
    'chart_avg_score' => 'Average na score',
    'chart_attempts' => 'Mga pagsubok',
    'chart_teachers' => 'Mga Child Development Worker (CDW)',
    'chart_parents' => 'Mga Magulang',
    'chart_pct_achieved' => '% Achieved',
    'chart_indicators' => ':pct% sa :count na indicators',
    'chart_unique_students' => 'Mga natatanging estudyante',
    'chart_students_tooltip' => ':label: :count na estudyante',
    'chart_score' => 'Score %',
    'chart_average' => 'Average %',
    'chart_avg_score_pct' => 'Average Score %',
    'chart_sessions' => 'Mga Session',
    'status_achieved' => 'Naabot',
    'status_in_progress' => 'Isinasagawa',
    'status_not_yet' => 'Hindi Pa',


    // TODO translate
    'scope_title' => 'What would you like to look at?',
    'scope_subtitle' => 'Pick a view to open the analytics. You can come back here at any time.',
    'scope_all_title' => 'All students',
    'scope_all_text' => 'Everyone together: the whole class picture.',
    'scope_section_title' => 'By section',
    'scope_section_text' => 'One class at a time.',
    'scope_individual_title' => 'Individual',
    'scope_individual_text' => 'Look at a single child in detail.',
    'scope_students_count' => ':count students',
    'scope_no_sections' => 'No sections yet.',
    'scope_no_students' => 'No students yet.',
    'scope_search' => 'Search students',
    'scope_no_match' => 'No student matches your search.',
    'scope_back' => 'Back to selection',
    'scope_viewing' => 'Viewing',
    'scope_viewing_all' => 'All students',
    'scope_viewing_section' => 'Section: :name',
    'scope_viewing_student' => 'Student: :name',
    'domain_choose_student' => 'Choose a student',
    'week_day' => 'Day',
    'week_present' => 'Present',
    'week_late' => 'Late',
    'week_absent' => 'Absent',
    'week_rate' => 'Attendance',
    'week_total' => 'Week total',
    'week_none' => 'No register yet',
    'week_today' => 'Today',
    'week_summary' => ':rate% attended in this period (:attended of :total marks)',
    'week_empty' => 'No attendance has been recorded in this period.',
    'chooser_title' => 'Choose a student',
    'chooser_search' => 'Search by name or section',
    'chooser_none' => 'No student matches your search.',
    'chooser_close' => 'Close',
    'chooser_current' => 'Current',
    'chooser_switch' => 'Switch student',
    'chooser_prompt_title' => 'Choose a student to begin',
    'chooser_prompt_text' => 'Pick a student to see their individual page. You can search by name.',
    'chooser_button' => 'Choose a student',
    'chooser_empty' => 'There are no students to choose from yet.',
    'period_week' => 'Week',
    'period_month' => 'Month',
    'period_prev' => 'Previous',
    'period_next' => 'Next',
    'period_pick' => 'Pick a date',
    'period_today' => 'Today',
    'period_week_of' => 'Week of :range',
    'period_hint_week' => 'Click a day to see its week.',
    'period_hint_month' => 'Click a day to see its month.',
    'period_view_month' => 'View :month',
    'period_column_week' => 'Week',
    'lpm_pick' => 'Select a student to view individual level progression.', // TODO translate
    'individual_analytics' => 'Individual Analytics', // TODO translate
    'student_search_hint' => 'Search by a student\'s full name or nickname.', // TODO translate
    'student_search_placeholder' => 'Enter full name or nickname', // TODO translate
    'student_search_empty' => 'No students found. Try another name or nickname.', // TODO translate
    'view_analytics' => 'View analytics', // TODO translate
    'leaderboards_title' => 'Leaderboards', // TODO translate
    'leaderboards_description' => 'Who is leading in every game, ECCD domain and activity type. Filter by category, topic or section.', // TODO translate
    'leaderboard_games' => 'Games', // TODO translate
    'standings_both' => 'Games and ECCD', // TODO translate
    'standings_games_only' => 'Games only', // TODO translate
    'leaderboard_domains' => 'ECCD domains', // TODO translate
    'leaderboard_activities' => 'Activities', // TODO translate
    'leaderboard_ranked' => 'ranked', // TODO translate
    'leaderboard_more' => 'more', // TODO translate
    'leaderboard_selected' => 'Selected', // TODO translate
    'leaderboard_category' => 'Category', // TODO translate
    'leaderboard_all' => 'All', // TODO translate
    'leaderboard_topic' => 'Topic', // TODO translate
    'leaderboard_all_topics' => 'All topics', // TODO translate
    'leaderboard_all_sections' => 'All sections', // TODO translate
    'leaderboard_show' => 'Show', // TODO translate
    'leaderboard_top' => 'Top :count', // TODO translate
    'leaderboard_everyone' => 'Everyone', // TODO translate
    'leaderboard_find' => 'Find a student', // TODO translate
    'leaderboard_search' => 'Search name', // TODO translate
    'leaderboard_reset' => 'Reset filters', // TODO translate
    'leaderboard_no_match' => 'No scores match these filters.', // TODO translate
    'interventions_pages' => 'Intervention pagination', // TODO translate
    'interventions_pages_top' => 'Intervention pagination (top)', // TODO translate
    'interventions_page' => 'Go to intervention page :page', // TODO translate
    'category_label' => 'Ipakita ang analytics tungkol sa',
    'category_help' => 'Pumili ng isang grupo para hindi magkahalo ang datos ng bata, CDW at sistema.',
    'categories' => ['children' => 'Mga bata', 'cdw' => 'Mga Child Development Worker (CDW)', 'system' => 'Sistema at mga account'],
];
