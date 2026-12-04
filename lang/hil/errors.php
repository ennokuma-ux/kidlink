<?php

return [

    'session_timeout_title' => 'Natapos na ang session - KidLink',
    'session_timeout_tag' => 'Natapos na ang session',
    'session_expired_h1' => 'Nag-expire ang session mo antes pa ini maipadala',
    'signout_intro' => 'Gina-log out sang KidLink ang mga session nga wala ginagamit sa :lifetime.',
    'lifetime_hours' => ':n ka oras',
    'lifetime_minutes' => ':n ka minuto',
    'token_mismatch' => 'Mas madugay nga nabuksan ang pahina nga ini, gani indi na nagtuhay ang security token sa form kag ginsikway ang pagsumitir imbes nga maproseso.',
    'nothing_saved' => 'Wala naka-save, kag wala bisan katunga nga naka-save: ginsikway ang kahilingan antes pa ini ginpatuman.',
    'page_working_on' => 'Ang pahina nga ginahimo mo amo ang',
    'sign_in_again' => 'Mag-sign in liwat',
    'reload_page' => 'I-reload ang pahina',
    'signin_returns' => 'Ang pag-sign in magabalik sa imo mismo sa pahina sa ibabaw, para maulit mo ang aksyon. Para malikawan ini, pabay-i nga bukas kag aktibo ang tab sang KidLink; ang bukas pero idle nga tab nagapabilin nga mainit ang session sini nga mag-inusara.',

    'db_missing_title' => 'Kinulang ang database driver',
    'config_problem' => 'Problema sa configuration',
    'db_h1_missing_ext' => 'Kinulang ang :ext extension sa PHP',
    'db_config_used' => 'Naka-configure ang KidLink nga gamiton ang :conn database connection, pero ang PHP binary nga subong nagahatod sang kahilingan nga ini ginpatindog nga wala ang :ext.',
    'db_queries_fail' => 'Nagabuang ang tanan nga query hasta nga patakaron mo ang app gamit ang PHP build nga may sini nga extension.',
    'currently_running' => 'Subong nga nagadalagan',
    'none' => 'wala',
    'how_to_fix' => 'Paano ini ayuhon',
    'db_fix_launcher' => 'Sugara ang app gamit ang project launcher imbes nga hubo lamang nga <code>php artisan serve</code>. Nagapili ini sang PHP nga may husto nga driver:',
    'db_fix_pick_binary' => 'Kung gusto mo nga ikaw mismo magpili sang binary, ining isa may naka-load nga :ext (PHP :version):',
    'db_fix_check_runtime' => 'Taningi ang runtime antes magsugod:',
    'db_static_note' => 'Ang statically compiled nga PHP (pananglitan isa ka single-file build) indi makaload sang :ext bilang shared extension gid, gani ang pag-ayo sini nagakahulugan sang pagbalhin sang PHP binaries imbes nga mag-edit sang ini file.',
    'db_skip_flag_note' => 'Ang pagpasa sang <code>--skip-runtime-check</code> sa <code>artisan serve</code> indi magabulig diri. Ginalaktawan lamang sini ang una nga tseke kag ginapadayon pa ang server, gani ang kada pahina padayon nga magapakita sang ining error.',

    'back_home' => 'Balik sa landing page',
    'http_403_title' => 'Indi ginapahanugutan - KidLink',
    'http_403_tag' => 'HTTP 403',
    'http_403_heading' => 'Indi ginapahanugutan',
    'http_403_message' => 'Indi ka ginapahanugutan nga makita ang pahina nga ini. Kon sa imo hunahuna sala ini, magbalik sa landing page ukon magpakigsulti sa imo maestra ukon tagdumala sang center.',
    'http_404_title' => 'Wala nakit-i ang pahina - KidLink',
    'http_404_tag' => 'HTTP 404',
    'http_404_heading' => 'Wala nakit-i ang pahina',
    'http_404_message' => 'Wala makit-i ang pahina nga imo ginapangita. Basi ginhampad ini, ukon basi mali ang address nga imo gintype.',
    'http_413_title' => 'File too large - KidLink', // TODO translate
    'http_413_tag' => 'HTTP 413', // TODO translate
    'http_413_heading' => 'File too large', // TODO translate
    'http_413_message' => 'The file is too big to send. Choose a smaller photo or file. Child photos can be up to :limit. Go back and try again.', // TODO translate
    'http_413_back' => 'Go back', // TODO translate
    'http_419_title' => 'Natapos na ang pahina - KidLink',
    'http_419_tag' => 'HTTP 419',
    'http_419_heading' => 'Natapos na ang pahina',
    'http_419_message' => 'Indi na balido ang security token para sa form nga ini, gani natapos ang pahina. Magbalik sa landing page kag sulayi liwat.',
    'http_429_title' => 'Masyado madamo nga kahilingan - KidLink',
    'http_429_tag' => 'HTTP 429',
    'http_429_heading' => 'Masyado madamo nga kahilingan',
    'http_429_message' => 'Mabaskog mo nga ginabuksan ang mga pahina. Pahuway anay sing madali, dayon sulayi liwat.',
    'http_500_title' => 'May natabo nga sala - KidLink',
    'http_500_tag' => 'HTTP 500',
    'http_500_heading' => 'May natabo nga sala',
    'http_500_message' => 'May indi ginapaabot nga error nga natabo samtang ginapakita ang pahina nga ini. Pwede ka magsulay liwat halin sa landing page.',
    'http_503_title' => 'Indi magamit ang serbisyo - KidLink',
    'http_503_tag' => 'HTTP 503',
    'http_503_heading' => 'Indi magamit ang serbisyo',
    'http_503_message' => 'Pansamantala nga indi magamit ang KidLink, permi bangod halos handa na ukon may maintenance ang site. Paki-sulayi liwat sa madali nga panahon halin sa landing page.',

];