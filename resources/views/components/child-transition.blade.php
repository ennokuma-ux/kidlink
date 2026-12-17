{{--
    Transition screens for child mode.

    Place this directly after <body> so it is in the page before the first
    paint. Only the student layout includes it.

    How it works
    - Leaving: a link click to another page does not jump straight away. The
      screen swells in over the old page for a moment, then the browser goes
      to the new page.
    - Arriving: when a student page opens straight after another one, the new
      page starts covered by the same screen and lifts it once it has loaded,
      so the two pages feel like one continuous change.
    - The arriving half is also what covers moves started by game code
      (location.href after a level), form posts and entering child mode, which
      cannot be intercepted on the way out. The old page leaves a note in
      sessionStorage ("klTransition") for the new one.
    - The message and game icon come from the destination: home, a game's level map,
      a level, or coming back after finishing one.
    - A refresh, the back button and any note older than 10 seconds show
      nothing. A CSS animation hides the screen by itself after 8 seconds, so a
      script problem can never leave a child stuck behind it.
    - Opt a link out with data-no-transition.
--}}
@php
    $student = \App\Support\Mascot::currentStudent();
    $mascot = \App\Support\Mascot::forSex($student?->sex);

    $games = collect(\App\Games\GameCatalog::all())
        // Sends the same icon artwork and fallback the destination uses.
        ->mapWithKeys(fn ($game) => [$game['slug'] => [
            'name' => $game['name'],
            'icon' => $game['icon'],
            'image' => \App\Support\Asset::v($game['image']),
        ]])
        ->all();

    $transitionConfig = [
        'base' => rtrim((string) parse_url(url('/student'), PHP_URL_PATH), '/'),
        'name' => $student?->first_name ?? '',
        'mascot' => [
            'wave' => asset(\App\Support\Mascot::path($mascot, 'start')),
            'cheer' => asset(\App\Support\Mascot::path($mascot, 'next')),
        ],
        'games' => $games,
        'practice' => __('games_progress.practice'),
        'text' => collect([
            'home_title', 'home_sub', 'home_back_title', 'home_back_sub',
            'game_title', 'game_sub', 'game_back_title', 'game_back_sub',
            'level_title', 'level_sub', 'enter_title', 'enter_sub',
            'default_title', 'default_sub',
        ])->mapWithKeys(fn ($key) => [$key => __('transition.'.$key)])->all(),
    ];
@endphp

<div id="kl-transition" role="status" aria-live="polite" aria-hidden="true">
    <div class="klt-shade"></div>
    @for($star = 0; $star < 5; $star++)
        <img class="klt-star" src="{{ asset('assets/images/game/objects/star.webp') }}" alt="">
    @endfor
    <div class="klt-body">
        <div class="klt-figure">
            <img class="klt-mascot" alt="" decoding="async">
            <span class="klt-badge" aria-hidden="true">
                <img alt="" hidden>
                <i class="ico" hidden></i>
            </span>
        </div>
        <h2 class="klt-title"></h2>
        <p class="klt-sub"></p>
        <div class="klt-dots" aria-hidden="true"><i></i><i></i><i></i></div>
    </div>
</div>
<script type="application/json" id="kl-transition-config">@json($transitionConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
<script>
(function () {
    var root = document.getElementById('kl-transition');
    var cfgEl = document.getElementById('kl-transition-config');
    if (!root || !cfgEl || window.__kidlinkChildTransition) return;
    window.__kidlinkChildTransition = true;

    var cfg = JSON.parse(cfgEl.textContent);
    var KEY = 'klTransition';
    var MAX_AGE_MS = 10000;      // a note older than this is ignored
    var LEAVE_MS = 340;          // the screen swells in, then we go
    var MIN_SHOW_MS = 700;       // the arriving screen stays at least this long
    var HARD_MAX_MS = 6500;      // ...and never longer than this
    var OUT_MS = 460;

    var titleEl = root.querySelector('.klt-title');
    var subEl = root.querySelector('.klt-sub');
    var mascotEl = root.querySelector('.klt-mascot');
    var badgeEl = root.querySelector('.klt-badge');
    var badgeArt = badgeEl.querySelector('img');
    var badgeIcon = badgeEl.querySelector('.ico');
    var leaving = false;
    var hideTimer = null;

    function fmt(text, vars) {
        return String(text).replace(/:(\w+)/g, function (m, key) {
            return Object.prototype.hasOwnProperty.call(vars || {}, key) ? vars[key] : m;
        });
    }

    // Path relative to /student, without a trailing slash ("/" for the root).
    function rel(pathname) {
        var p = pathname;
        if (cfg.base && p.indexOf(cfg.base) === 0) p = p.slice(cfg.base.length);
        p = p.replace(/\/+$/, '');
        return p === '' ? '/' : p;
    }

    // Chooses the loader text and artwork for a destination.
    function describe(path, from, kind) {
        var T = cfg.text;
        var fromGame = /^\/games?\//.test(from);
        var m;

        if (kind === 'enter') {
            return { title: fmt(T.enter_title, { name: cfg.name }), sub: T.enter_sub, mascot: 'wave' };
        }
        if (path === '/home') {
            return fromGame
                ? { title: T.home_back_title, sub: T.home_back_sub, mascot: 'cheer' }
                : { title: T.home_title, sub: T.home_sub, mascot: 'wave' };
        }
        if ((m = path.match(/^\/games\/([^\/]+)\/play\/(\d+)/))) {
            return { title: fmt(T.level_title, { n: m[2] }), sub: T.level_sub, mascot: 'wave', game: m[1] };
        }
        if ((m = path.match(/^\/games\/([^\/]+)\/practice$/))) {
            return { title: cfg.practice, sub: T.level_sub, mascot: 'wave', game: m[1] };
        }
        if ((m = path.match(/^\/games?\/([^\/]+)$/))) {
            var cameBack = from.indexOf('/games/' + m[1] + '/play/') === 0;
            var game = cfg.games[m[1]];
            return cameBack
                ? { title: T.game_back_title, sub: T.game_back_sub, mascot: 'cheer', game: m[1] }
                : { title: fmt(T.game_title, { game: game ? game.name : '' }), sub: T.game_sub, mascot: 'wave', game: m[1] };
        }
        return { title: T.default_title, sub: T.default_sub, mascot: 'wave' };
    }

    // Shows the glyph if the destination image cannot be loaded.
    function showBadgeFallback() {
        badgeArt.hidden = true;
        badgeIcon.hidden = false;
    }

    badgeArt.addEventListener('error', showBadgeFallback);

    // Updates the message, mascot and icon for the destination.
    function render(info) {
        var game = info.game ? cfg.games[info.game] : null;
        titleEl.textContent = info.title;
        subEl.textContent = info.sub;
        mascotEl.src = cfg.mascot[info.mascot] || cfg.mascot.wave;
        badgeEl.style.display = game ? 'flex' : 'none';
        if (!game) return;
        badgeIcon.className = 'ico ico-' + game.icon;
        badgeArt.hidden = !game.image;
        badgeIcon.hidden = !!game.image;
        if (game.image) badgeArt.src = game.image;
    }

    function reveal(instant) {
        clearTimeout(hideTimer);
        root.classList.remove('is-out');
        root.classList.toggle('is-instant', !!instant);
        root.setAttribute('aria-hidden', 'false');
        root.classList.add('is-in');
    }

    function lift() {
        root.classList.remove('is-instant', 'is-in');
        root.classList.add('is-out');
        root.setAttribute('aria-hidden', 'true');
        clearTimeout(hideTimer);
        hideTimer = setTimeout(function () { root.classList.remove('is-out'); }, OUT_MS);
    }

    function reset() {
        leaving = false;
        clearTimeout(hideTimer);
        root.classList.remove('is-in', 'is-out', 'is-instant');
        root.setAttribute('aria-hidden', 'true');
    }

    function note(extra) {
        try {
            var data = { ts: Date.now(), from: rel(window.location.pathname) };
            if (extra) for (var k in extra) data[k] = extra[k];
            sessionStorage.setItem(KEY, JSON.stringify(data));
        } catch (e) { /* private mode: the arrival screen is simply skipped */ }
    }

    // ---- arriving ----------------------------------------------------------
    (function arrive() {
        var flag = null;
        try {
            flag = JSON.parse(sessionStorage.getItem(KEY));
            sessionStorage.removeItem(KEY);
        } catch (e) { return; }
        if (!flag || !flag.ts || Date.now() - flag.ts > MAX_AGE_MS) return;

        var navEntry = window.performance && performance.getEntriesByType
            ? performance.getEntriesByType('navigation')[0] : null;
        if (navEntry && (navEntry.type === 'reload' || navEntry.type === 'back_forward')) return;

        var startedAt = Date.now();
        var finished = false;
        render(describe(rel(window.location.pathname), flag.from || '/', flag.kind));
        reveal(true);

        function finish() {
            if (finished) return;
            finished = true;
            setTimeout(lift, Math.max(0, MIN_SHOW_MS - (Date.now() - startedAt)));
        }
        if (document.readyState === 'complete') finish();
        else window.addEventListener('load', finish);
        setTimeout(finish, HARD_MAX_MS);
    })();

    // ---- leaving -----------------------------------------------------------
    // Registered before the page loader's own handlers (this component sits at
    // the top of <body>), so a link we take over is already cancelled by the
    // time the loader looks at it.
    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        var link = event.target.closest && event.target.closest('a[href]');
        if (!link) return;
        if (link.hasAttribute('download') || link.hasAttribute('data-no-transition')) return;
        if (link.target && link.target !== '_self') return;

        var raw = link.getAttribute('href') || '';
        if (/^(#|javascript:|mailto:|tel:|sms:|blob:|data:)/i.test(raw)) return;

        var url;
        try { url = new URL(link.href, window.location.href); } catch (e) { return; }
        if (url.origin !== window.location.origin) return;
        if (url.pathname === window.location.pathname && url.search === window.location.search) return;

        event.preventDefault();
        if (leaving) return;
        leaving = true;

        // Other scripts' handlers on the same click have already run (we are on
        // document), so if one of them cancelled the click we never get here.
        render(describe(rel(url.pathname), rel(window.location.pathname)));
        reveal(false);
        setTimeout(function () { window.location.href = url.href; }, LEAVE_MS);
        // If the next page never answers, give the page back instead of
        // swallowing every later tap.
        setTimeout(reset, HARD_MAX_MS + 2500);
    });

    // Every other way of leaving (game code, form posts) is covered on arrival.
    // Always leave the note, even when the browser keeps this page in its
    // back/forward cache (persisted): that is the common case, and the note
    // simply expires if nothing reads it.
    window.addEventListener('pagehide', function () { note(); });

    // Back/forward cache restores the page exactly as it was, screen and all.
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) reset();
    });

    // Have the mascots ready so they are there when it counts.
    window.addEventListener('load', function () {
        var urls = [cfg.mascot.wave, cfg.mascot.cheer];
        urls.forEach(function (src) { var img = new Image(); img.src = src; });
    });
})();
</script>
