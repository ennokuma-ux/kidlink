<?php

return [

    // Page titles
    'title_admin' => 'Analytics sang Sistema',
    'page_title_admin' => 'Analytics sang Sistema',

    // Filters
    'section' => 'Seksyon',
    'all_sections' => 'Tanán nga mga seksyon',
    'student' => 'Estudyante',
    'all_students' => 'Tanán nga mga estudyante',
    'search_students' => 'Pangitaa ang estudyante...',
    'no_matching_students' => 'Wala sang nakita nga estudyante',
    'sort_label' => 'Ihanay ang mga estudyante base sa',
    'sort_section' => 'Seksyon, kag kahuman ang pangalan',
    'sort_name' => 'Pangalan (A-Z)',
    'sort_performance' => 'Ang mga kinahanglan pamansin anay',
    'sort_rank' => 'I-rank base sa accuracy',
    'apply' => 'I-apply',
    'clear' => 'Tangtangon',
    'sections_label' => 'Mga Seksyon',
    'selected_blurb' => 'Ang kada numero sa sini nga pahina para kay',
    'alone' => 'lamang.',
    'show_cohort' => 'Ipakita liwat ang bug-os nga cohort',
    'show_centre' => 'Ipakita liwat ang bug-os nga center',
    'showing_assigned' => 'Ginapakita ang :shown sa :total nga nakatalagang estudyante.',
    'showing_enrolments' => 'Ginapakita ang :shown sa :total nga aktibo nga enrolment.',

    // Narrative headings
    'heading_student_summary' => 'Sumaryo sang Estudyante',
    'heading_cohort_summary' => 'Sumaryo sang Cohort',
    'heading_student_overview' => 'Overview sang Estudyante',
    'heading_system_overview' => 'Overview sang Sistema',

    // Plural marker words
    'year_word' => 'ka tuig',
    'game_level_word' => 'ka lebel sang dula',
    'absence_word' => 'ka pagliban',
    'arrival_word' => 'ka ulihi nga pag-abot',
    'student_word' => 'ka estudyante',
    'active_word' => 'aktibo',
    'teacher_word' => 'ka CDW',
    'admin_word' => 'ka super admin',
    'point_word' => 'ka punto',

    // Attendance clauses
    'attclause_none' => 'kag wala sang na-record nga pagliban.',
    'attclause_abs' => 'nga may :abs :absencesword.',
    'attclause_both' => 'nga may :abs :absencesword kag :late :arrivalsword.',

    // Narrative sentences
    'student_narr' => ':name (:section, :age :ageword) nakakompleto sang :games :gamelevels nga may average accuracy nga :pct%, nakaangkon sang :points nga puntos. Ang porsyento sang pagtambong amo ang :rate%',
    'cohort_head' => 'Ang grupo sini nga :students :studword (:active :actword) nakakompleto sang :games :gamelevels nga may average accuracy nga :pct%. Ang porsyento sang pagtambong amo ang :rate%',
    'cohort_interventions' => ':count ka estudyante ang nagakinahanglan sang interbensyon kay indi kumpirmado ang attendance ukon may topiko nga wala sang na-record nga score',
    'cohort_recommended' => ':count ka estudyante ang manubo sa ginapaabot nga mga lebel',
    'cohort_none' => 'Wala sang estudyante nga nagakinahanglan sang interbensyon subong.',
    'no_records_yet' => 'Wala pa sang rekord ining estudyante.',
    'no_students_yet' => 'Wala pa sang estudyante nga naka-assign sa imo. Kon may mga naka-enroll, makita diri ang descriptive analytics.',
    'intervention_required' => 'Kinahanglan ang interbensyon: :reasons.',
    'intervention_recommended' => 'Ginarekomenda ang interbensyon: :needs. Ginasugyot nga plano: :plan',
    'no_interventions_now' => 'Wala sang interbensyon nga kinahanglan subong.',

    // Admin narratives
    'admin_student_narr' => ':name (:section, :age :ageword) nakakompleto sang :games :gamelevels nga may accuracy nga :pct% kag nakaangkon sang :points :pointword, nga may attendance nga :rate%.',
    'system_head' => 'May :students ka profile sang bata ang KidLink (average nga edad nga :age ka tuig), :teachers :teacherword, may :parents nga rehistrado nga mga ginikanan kag :admins :adminword. Nakakompleto ang mga estudyante sang :levels ka lebel sang dula kag nakaangkon sang :points :pointword, nga may system-wide nga accuracy sang dula nga :pct% kag attendance nga :rate%.',
    'system_lowest' => 'Ang mga estudyante nga may pinakamanubo nga performance subong may average nga :pct%.',
    'system_interventions' => ':count ka enrolment ang nagakinahanglan sang interbensyon kay indi kumpirmado ang attendance ukon may topiko nga wala sang na-record nga score',

    // Headline stats
    'stat_active_students' => 'Aktibo nga mga Estudyante',
    'stat_of_enrolled' => 'sa :count nga naka-enrol',
    'stat_avg_game_accuracy' => 'Average nga Game Accuracy',
    'stat_levels_played' => ':count nga levels nga ginlaro',
    'stat_attendance_rate' => 'Rate sang Pagtambong',
    'stat_late_arrivals' => ':count ka ulihi nga pag-abot',
    'stat_points_awarded' => 'Mga Puntos nga Naangkon',
    'stat_all_time' => 'sa bug-os nga panahon',
    'stat_game_levels_played' => 'Mga Lebel sang Dula nga Ginlaro',
    'stat_avg_accuracy_suffix' => ':pct% nga average accuracy',
    'line_absences_late' => ':abs ka pagliban, :late ka ulihi',
    'stat_age' => 'Edad',
    'stat_total_accounts' => 'Kabuuan nga mga Account',
    'stat_inactive' => ':count nga inactive',
    'stat_overall_average' => 'Pangkabug-osan nga Average',
    'stat_domain_mastery' => 'Pagkadalubhasa sa Domain',
    'stat_activities_scored' => 'Mga Activity nga Na-score',

    // Data quality
    'dq_title' => 'Pagsuskis sa Kalidad sang Data',
    'dq_subtitle' => 'Mga rekord nga nagakinahanglan sang atensyon sang administrasyon antes masaligan ang pag-report.',
    'dq_no_teacher' => 'Mga estudyante nga wala naka-assign nga CDW',
    'dq_no_parent' => 'Mga estudyante nga wala naka-link nga ginikanan',
    'dq_inactive_users' => 'Inactive nga mga user account',
    'dq_teachers_no_students' => 'Mga CDW nga wala estudyante',

    // Growth
    'growth_title' => 'Pagtubo sang Account base sa Role',
    'growth_subtitle' => 'Bag-o nga mga account nga gintuga kada bulan sa naglabay nga 6 ka bulan.',
    'centre_attendance_title' => 'Rate sang Pagtambong sang Center',
    'centre_attendance_subtitle' => 'Porsyento sang mga attendance nga rekord nga naka-mark nga present, sa naglabay nga 6 ka bulan.',
    'weekly_trend_title' => 'Weekly nga Gameplay Trend',
    'weekly_subtitle_short' => 'Mga lebel nga nahuman kada semana (bars) batok sa average accuracy (line).',
    'weekly_subtitle_long' => 'Mga lebel nga nahuman kada semana (bars) batok sa average accuracy (line), sa naglabay nga 8 ka semana.',
    'attendance_trend_title' => 'Trend sang Rate sang Pagtambong',
    'attendance_trend_subtitle' => 'Porsyento sang kada-adlaw nga attendance nga rekord nga naka-mark nga present, sa naglabay nga 6 ka bulan.',
    'this_week_title' => 'Pagbuwag sa Semana nga Ini',
    'this_week_subtitle' => 'Kada-adlaw nga kadamuon sang mga present, absent kag late nga estudyante.',
    'game_popularity_title' => 'Pagkapopular sang Dula',
    'game_popularity_subtitle' => 'Indi parehas nga mga estudyante nga naglaro sang kada dula, kag ang ila average accuracy.',

    // Domains
    'domain_mastery_title' => 'Pagkadalubhasa sa ECCD Domain',
    'domain_mastery_subtitle_teacher' => 'Bahagi sang mga indicator nga naka-mark nga Achieved, :who.',
    'domain_who_name' => 'para kay :name',
    'domain_mastery_subtitle_admin' => 'Bahagi sang mga indicator nga naka-mark nga Achieved sa tanán nga mga estudyante, nga naka-rank halin sa pinakanami sadto sa pinakamalain.',
    'indicator_status_title' => 'Pagbulag-bulag sang Status sang Indicator',
    'indicator_status_subtitle' => 'Kada ECCD indicator base sa assessment status.',
    'domain_selection_title' => 'Pag-uswag sang ECCD kada Estudyante',
    'domain_selection_prompt' => 'Pumili sang isa ka estudyante para makita ang ila ECCD development radar kag status sang indicator.',
    'domain_selection_hint' => 'Mamili sang estudyante sa lista para maabli ang view sang isa ka bata.',
    'domain_pick_title' => 'Magpili sang Bata',
    'domain_pick_subtitle' => 'Mamili sang estudyante para makita ang ila nga developmental domains.',
    'status_subtitle_parent' => 'Natapos na batok sa ginahimo batok sa wala pa',
    'age_dist_title' => 'Pag-apud-apod sang Edad',
    'age_dist_subtitle_selected' => 'Edad sa mga tuig.',
    'age_dist_subtitle_cohort' => 'Aktibo nga mga estudyante nga naka-grupo base sa edad sa mga tuig.',

    // Game performance
    'game_perf_breakdown' => 'Detalye sang Game Performance',
    'gp_subtitle' => 'Average accuracy, kabuuan sang mga lebel nga gintilawan kag pinakamataas nga lebel nga naabot para sa kada isa sang lima ka dula.',
    'th_game' => 'Dula',
    'th_levels_played' => 'Mga Lebel nga Ginlaro',
    'th_avg_accuracy' => 'Average nga Accuracy',
    'th_highest_level' => 'Pinakamataas nga Lebel',
    'th_interpretation' => 'Interpretasyon',
    'interp_confident' => 'Kompyansa ang mga estudyante sa dula nga ini.',
    'interp_progress' => 'Maayo ang progress pero ginabantayan ang pag-review.',
    'interp_reteach' => 'Pumapas-o ang kadam-an sang mga pagsubok, itudlo liwat ang parte nga ini.',
    'not_started' => 'Wala pa nagsugod.',
    'no_game_data' => 'Wala pa sang data sang dula.',

    // Student comparison
    'student_comparison' => 'Paghambing sang Estudyante',
    'sc_subtitle' => 'Average accuracy kada dula para sa kada estudyante.',
    'no_student_data' => 'Wala pa sang data sang estudyante.',

    // Recommended interventions
    'recommended_interventions' => 'Ginarekomenda nga mga Interbensyon',
    'ri_subtitle' => 'Gikan sa mga ECCD domain nga manubo sa 50% kag game accuracy nga manubo sa 60%.',
    'needs_label' => 'Kinahanglan:',
    'plan_label' => 'Plano:',
    'no_interventions_needed' => 'Wala sang interbensyon nga kinahanglan',
    'no_interventions_desc_teacher' => 'Natugunan sang kada estudyante ang mga ginapaabot nga lebel sa tanán nga domain kag dula.',
    'no_interventions_desc_admin' => 'Natugunan sang tanán nga mga estudyante ang mga ginapaabot nga lebel.',

    // Severity badges
    'severity_high' => 'Mataas',
    'severity_medium' => 'Kasarangan',
    'severity_low' => 'Mababa',

    // Score by category
    'score_by_category' => 'Score base sa Kategorya',
    'score_by_category_per_student' => 'Score base sa Kategorya, Kada Estudyante',
    'category_blurb_selected' => 'Kada kategorya naka-score nga mag-isa, gani ang bata nga malakas sa mga letra kag maluya sa mga porma makita imbes nga natago sa iya sa isa ka average. Ang dash nagakahulugan nga wala pa sang data nga na-record para sa sina nga kategorya.',
    'category_blurb_cohort' => 'Kada kategorya naka-score nga mag-isa, gani ang bata nga malakas sa mga letra kag maluya sa mga porma makita imbes nga natago sa iya sa isa ka average. Ang dash nagakahulugan nga wala pa sang data nga na-record para sa sina nga kategorya. Mag-pili sang estudyante sa taas para makita sa detalye ang isa ka bata.',
    'th_section' => 'Seksyon',
    'th_game_accuracy' => 'Accuracy sang Dula',
    'th_eccd_mastery' => 'ECCD mastery',
    'th_game_avg' => 'Average sang Dula',
    'th_eccd_avg' => 'ECCD avg',
    'th_points_earned' => 'Mga puntos nga naangkon',
    'th_total_pts' => 'Kabuuan nga pts',
    'no_points_yet' => 'Wala pa sang puntos',
    'legend_on_track' => 'nasa husto nga dalan',
    'legend_needs_practice' => 'kinahanglan sang practice',
    'legend_priority' => 'prioridad',

    // Average by section
    'avg_score_by_section' => 'Average Score base sa Seksyon',
    'asbs_subtitle' => 'Ang parehas nga category scores, nga may average kada seksyon.',
    'th_students' => 'Mga Estudyante',
    'th_student' => 'Estudyante',
    'th_avg_game_accuracy' => 'Average accuracy sang dula',
    'th_avg_eccd_mastery' => 'Average ECCD mastery',
    'th_avg_points' => 'Average nga puntos',
    'th_total_points' => 'Kabuuan nga puntos',

    // Exceeding & struggling
    'exceeding_struggling' => 'Sin-o ang Nagapalampas kag Sin-o ang Nagakabudlayan',
    'es_subtitle' => 'Kada topiko: ang mga estudyante nga :exceeding% ukon labaw pa nagapalampas, ang mga estudyante nga manubo sa :struggling% nagakabudlayan. Ginapakita ang top 4 nga mga pangalan sa kada column.',
    'th_topic' => 'Topiko',
    'th_type' => 'Matang',
    'th_learners' => 'Mga Estudyante',
    'th_cohort_avg' => 'Average sang Cohort',
    'th_exceeding' => 'Nagapalampas',
    'th_struggling' => 'Nagakabudlayan',
    'no_scores_recorded' => 'Wala pa sang na-record nga score sa dula, ECCD ukon activity.',

    // Activity performance
    'activity_performance' => 'Performance sang Activity',
    'ap_subtitle' => 'Average activity score base sa matang sa tanán nga na-record nga partisipasyon.',

    // Level progression
    'level_progress_map' => 'Mapa sang Progreso sang mga Lebel',
    'lpm_subtitle_selected' => 'Diin nga mga lebel ang naabot ni :name sa kada dula.',
    'lpm_subtitle_cohort' => 'Kadamuon sang mga indi parehas nga estudyante nga nakaabot sa kada lebel.',

    // Admin tables
    'teacher_caseload' => 'Caseload sang Child Development Worker (CDW)',
    'tc_subtitle' => 'Damuon sang estudyante, damuon sang gameplay kag mga na-assess nga resulta kada CDW.',
    'th_teacher' => 'Child Development Worker (CDW)',
    'th_active' => 'Aktibo',
    'th_eccd_achieved' => 'ECCD nga Achieved',
    'th_rating' => 'Rating',
    'top_performing' => 'Mga Pinakanami nga mga Estudyante',
    'tp_subtitle' => 'Pinakamataas nga average game accuracy sa bug-os nga sistema, nga may separado nga score kada dula.',
    'th_avg' => 'Avg',
    'th_points' => 'Puntos',
    'th_plays' => 'Mga Dula',
    'needing_support' => 'Mga Estudyante nga Nagakinahanglan sang Suporta',
    'rs_subtitle' => 'Pinakamanubo nga average game accuracy sa bug-os nga sistema, nga may separado nga score kada dula.',
    'centre_interventions' => 'Mga Interbensyon sa Bug-os nga Center',
    'ci_subtitle' => 'Mga estudyante nga may ECCD domain nga manubo sa 50% ukon game accuracy nga manubo sa 60%.',
    'students_per_class' => 'Mga Estudyante kada Klase',
    'spc_subtitle' => 'Kadamuon sang enrolment nga naka-grupo base sa naka-assign nga klase.',
    'unassigned' => 'Wala naka-assign',
    'no_enrolments_yet' => 'Wala pa sang enrolment.',
    'no_teacher_accounts' => 'Wala pa sang Child Development Worker (CDW) account.',
    'describe_excellent' => 'Labing maayo',
    'describe_good' => 'Maayo',
    'describe_fair' => 'Kasarangan',
    'describe_needs_work' => 'Kinahanglan pa sang pag-uswag',
    'describe_critical' => 'Kritikal',

    // Parent page
    'analytics_title_for' => 'Analytics ni :name',
    'analytics_subtitle' => 'Deskriptibo nga overview sang mga score, development, dula kag pagtambong',
    'score_trend' => 'Trend sang Score',
    'recorded_days' => ':count nga na-record nga adlaw',
    'no_game_scores' => 'Wala pa sang na-record nga score sa dula',
    'developmental_domains' => 'Mga Developmental Domain',
    'indicators_assessed' => ':count nga indicator nga na-assess',
    'no_indicators_assessed' => 'Wala pa nga na-assess nga developmental indicator',
    'no_indicators_assessed_short' => 'Wala pa sang na-assess nga indicator',
    'area_performance' => 'Performance sang Area',
    'area_subtitle' => 'Average score base sa activity area',
    'no_activity_scores' => 'Wala pa sang activity score',
    'game_performance' => 'Game Performance',
    'sessions_played' => ':count ka session nga ginlaro',
    'no_games_played' => 'Wala pa nga ginlaro',
    'attendance_trend' => 'Trend sang Pagtambong',
    'last_8_weeks' => 'Ulhi nga 8 ka semana',
    'no_attendance_recent' => 'Wala na-record nga pagtambong sa ulhi nga 8 ka semana',
    'insights' => 'Mga Insight',
    'no_data_recorded' => 'Wala pa sang na-record nga data.',
    'insight_mastery_high' => 'Na-master na ni :name ang :pct% sang mga nasulay nga indicator sang pagtubo, maayo ang kabilugan nga progreso.',
    'insight_mastery_some' => ':pct% sang mga nasulay nga indicator sang pagtubo ang may marka nga Achieved. May :count indicator sa rekord.',
    'insight_strongest' => 'Pinakamakusog nga domain: :domain (:pct% achieved).',
    'insight_weakest' => 'Domain nga kinahanglan pa sang ensayo: :domain (:pct% achieved).',
    'insight_best_area' => 'Pinakamaayo nga aktibidad: :area sa :pct%.',
    'insight_focus_area' => 'Aktibidad nga dapat tutukan: :area sa :pct%.',
    'insight_attendance_low' => 'Ang pagtambong :rate% sa :days ka adlaw nga na-rekord, kubos sa target nga 85%.',
    'insight_attendance_ok' => 'Maayo ang pagtambong sa :rate% sa :days ka adlaw nga na-rekord.',
    'insight_no_games' => 'Wala pa sang na-rekord nga sesyon sang hampang, maghampang agud makasugod sang trend sang iskor.',

    // Chart labels
    'chart_present_rate' => 'Rate sang present %',
    'chart_present' => 'Presente',
    'chart_absent' => 'Wala',
    'chart_late' => 'Naulihi',
    'chart_achieved' => 'Achieved %',
    'chart_students' => 'Estudyante',
    'chart_levels_played' => 'Mga lebel nga ginlaro',
    'chart_avg_accuracy' => 'Average accuracy %',
    'chart_levels' => 'Mga Lebel',
    'chart_avg_score' => 'Average nga score',
    'chart_attempts' => 'Mga pagsubok',
    'chart_teachers' => 'Mga Child Development Worker (CDW)',
    'chart_parents' => 'Mga Ginikanan',
    'chart_pct_achieved' => '% Achieved',
    'chart_indicators' => ':pct% sa :count ka indicators',
    'chart_unique_students' => 'Indi parehas nga mga estudyante',
    'chart_students_tooltip' => ':label: :count ka estudyante',
    'chart_score' => 'Score %',
    'chart_average' => 'Average %',
    'chart_avg_score_pct' => 'Average Score %',
    'chart_sessions' => 'Mga Session',
    'status_achieved' => 'Naabot',
    'status_in_progress' => 'Ginahimo',
    'status_not_yet' => 'Wala Pa',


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
    'category_label' => 'Ipakita ang analytics parte sa',
    'category_help' => 'Magpili sang isa ka grupo agod indi magsambit ang datos sang bata, CDW kag sistema.',
    'categories' => ['children' => 'Mga bata', 'cdw' => 'Mga Child Development Worker (CDW)', 'system' => 'Sistema kag mga account'],
];
