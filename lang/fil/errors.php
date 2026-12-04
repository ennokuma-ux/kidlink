<?php

return [

    'session_timeout_title' => 'Nag-expire ang session - KidLink',
    'session_timeout_tag' => 'Nag-expire ang session',
    'session_expired_h1' => 'Nag-expire ang iyong session bago pa ito naipadala',
    'signout_intro' => 'Ina-log out ng KidLink ang mga session na hindi ginagamit nang :lifetime.',
    'lifetime_hours' => ':n oras',
    'lifetime_minutes' => ':n minuto',
    'token_mismatch' => 'Mas matagal nakabukas ang pahinang ito, kaya hindi na tumugma ang security token sa form at tinanggihan ang pagsusumite sa halip na ito ay maproseso.',
    'nothing_saved' => 'Walang nai-save, at walang na-save na kalahati: tinanggihan ang kahilingan bago pa ito isagawa.',
    'page_working_on' => 'Ang pahinang ginagawa mo ay',
    'sign_in_again' => 'Mag-sign in muli',
    'reload_page' => 'I-reload ang pahina',
    'signin_returns' => 'Ang pag-sign in ay magdadala sa iyo pabalik mismo sa pahina sa itaas, upang maulit mo ang aksyon. Upang maiwasan ito, iwanang bukas at aktibo ang tab ng KidLink; ang isang bukas ngunit naka-idle na tab ay pinapanatili pa rin ang session nito nang mag-isa.',

    'db_missing_title' => 'Kulang ang database driver',
    'config_problem' => 'Problema sa configuration',
    'db_h1_missing_ext' => 'Kulang ang :ext extension sa PHP',
    'db_config_used' => 'Naka-configure ang KidLink na gamitin ang :conn database connection, ngunit ang PHP binary na kasalukuyang naghahatid ng kahilingang ito ay binuo nang walang :ext.',
    'db_queries_fail' => 'Bumabagsak ang lahat ng query hanggang patakbuhin mo ang app gamit ang PHP build na may kasamang extension na ito.',
    'currently_running' => 'Kasalukuyang tumatakbo',
    'none' => 'wala',
    'how_to_fix' => 'Paano ito ayusin',
    'db_fix_launcher' => 'Simulan ang app gamit ang project launcher sa halip na hubad na <code>php artisan serve</code>. Pumipili ito ng PHP na may tamang driver:',
    'db_fix_pick_binary' => 'Kung mas gusto mong pumili mismo ng binary, ang isang ito ay may nakaload na :ext (PHP :version):',
    'db_fix_check_runtime' => 'Suriin ang runtime bago magsimula:',
    'db_static_note' => 'Ang isang statically compiled na PHP (halimbawa isang single-file build) ay hindi makakaload ng :ext bilang shared extension sa lahat, kaya ang pag-aayos nito ay nangangahulugan ng paglipat ng PHP binaries sa halip na mag-edit ng ini file.',
    'db_skip_flag_note' => 'Ang pagpasa ng <code>--skip-runtime-check</code> sa <code>artisan serve</code> ay hindi makakatulong dito. Nilalaktawan lamang nito ang paunang tseke at pinapatuloy pa rin ang server, kaya ang bawat pahina ay patuloy na magpapakita ng error na ito.',

    'back_home' => 'Bumalik sa landing page',
    'http_403_title' => 'Hindi pinahihintulutan - KidLink',
    'http_403_tag' => 'HTTP 403',
    'http_403_heading' => 'Hindi pinahihintulutan',
    'http_403_message' => 'Hindi ka pinahihintulutang makita ang pahinang ito. Kung sa palagay mo ay may pagkakamali, bumalik sa landing page o makipag-ugnayan sa iyong guro o tagapangasiwa ng center.',
    'http_404_title' => 'Hindi nahanap ang pahina - KidLink',
    'http_404_tag' => 'HTTP 404',
    'http_404_heading' => 'Hindi nahanap ang pahina',
    'http_404_message' => 'Hindi natagpuan ang pahinang hinahanap mo. Maaaring nailipat ito, o maaaring mali ang address na iyong itinype.',
    'http_413_title' => 'File too large - KidLink', // TODO translate
    'http_413_tag' => 'HTTP 413', // TODO translate
    'http_413_heading' => 'File too large', // TODO translate
    'http_413_message' => 'The file is too big to send. Choose a smaller photo or file. Child photos can be up to :limit. Go back and try again.', // TODO translate
    'http_413_back' => 'Go back', // TODO translate
    'http_419_title' => 'Nag-expire ang pahina - KidLink',
    'http_419_tag' => 'HTTP 419',
    'http_419_heading' => 'Nag-expire ang pahina',
    'http_419_message' => 'Hindi na balido ang security token para sa form na ito, kaya nag-expire ang pahina. Bumalik sa landing page at subukang muli.',
    'http_429_title' => 'Masyadong maraming kahilingan - KidLink',
    'http_429_tag' => 'HTTP 429',
    'http_429_heading' => 'Masyadong maraming kahilingan',
    'http_429_message' => 'Mabilis mong binubuksan ang mga pahina. Magpahinga muna nang kaunti, pagkatapos subukang muli.',
    'http_500_title' => 'May nangyaring mali - KidLink',
    'http_500_tag' => 'HTTP 500',
    'http_500_heading' => 'May nangyaring mali',
    'http_500_message' => 'May hindi inaasahang error na naganap habang ipinakikita ang pahinang ito. Maaari kang sumubok muli mula sa landing page.',
    'http_503_title' => 'Hindi magamit ang serbisyo - KidLink',
    'http_503_tag' => 'HTTP 503',
    'http_503_heading' => 'Hindi magamit ang serbisyo',
    'http_503_message' => 'Pansamantalang hindi magamit ang KidLink, karaniwang dahil halos handa na o pansamantalang nasa maintenance ang site. Pakisubukang muli sa madaling panahon mula sa landing page.',

];