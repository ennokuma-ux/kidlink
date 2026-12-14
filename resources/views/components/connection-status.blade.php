{{--
    "Connection lost" screen, shared by every layout.

    - Covers the page the moment KidLink cannot be reached, and uncovers it on
      its own once the connection is back. The page is never reloaded, so a
      child in the middle of a game keeps their place.
    - navigator.onLine only knows about the network adapter, so it cannot tell
      "Wi-Fi without internet" or "server down" from a working connection. The
      screen therefore also pings /up (the framework health route: no login, no
      database) and only trusts a failed ping, never a single failed request.
    - Retries every few seconds with a growing delay; "Try again" checks now.
    - While offline, link clicks and form submits are cancelled so nobody lands
      on the browser's own error page and loses the screen they were on.
    - Other scripts can listen for the window events "kidlink:offline" and
      "kidlink:online".
    - Children get a friendlier version of the same screen.
--}}
@php
    $isChild = auth()->check() && auth()->user()->role === 'student';
    $offlineConfig = [
        'ping' => url('/up'),
        'child' => $isChild,
        'text' => [
            'checking' => __('connection.checking'),
            'retryIn' => __('connection.retry_in'),
            'backOnline' => __($isChild ? 'connection.child_back_online' : 'connection.back_online'),
        ],
    ];
@endphp
<style>
    #kl-offline{position:fixed;inset:0;z-index:2147483500;display:none;align-items:center;justify-content:center;padding:20px;background:rgb(var(--kl-ink) / .72);-webkit-backdrop-filter:blur(3px);backdrop-filter:blur(3px)}
    #kl-offline.is-visible{display:flex;animation:klo-fade .2s ease-out}
    #kl-offline .klo-card{width:100%;max-width:420px;padding:32px 28px 26px;background:rgb(var(--kl-surface));border-radius:22px;box-shadow:0 18px 50px rgb(var(--kl-ink) / .35);text-align:center;font-family:'Inter',system-ui,-apple-system,"Segoe UI",sans-serif;color:rgb(var(--kl-ink))}
    #kl-offline .klo-icon{width:92px;height:92px;margin:0 auto 14px;border-radius:50%;background:rgb(var(--kl-warning-container));display:flex;align-items:center;justify-content:center}
    #kl-offline .klo-icon svg{width:54px;height:54px}
    #kl-offline .klo-zzz{display:none;font:800 15px/1 'Inter', system-ui, sans-serif;fill:rgb(var(--kl-primary))}
    #kl-offline .klo-title{margin:0 0 8px;font-size:22px;font-weight:800;line-height:1.2}
    #kl-offline .klo-body{margin:0 0 18px;font-size:14px;line-height:1.55;color:rgb(var(--kl-ink-muted))}
    #kl-offline .klo-status{min-height:20px;margin:0 0 14px;font-size:13px;font-weight:600;color:rgb(var(--kl-ink-muted))}
    #kl-offline .klo-btn{appearance:none;border:0;cursor:pointer;padding:12px 26px;border-radius:12px;background:rgb(var(--kl-primary));color:rgb(var(--kl-surface));font:700 15px/1 'Inter',system-ui,-apple-system,"Segoe UI",sans-serif;box-shadow:0 4px 0 rgb(var(--kl-on-info-container));transition:transform .08s,box-shadow .08s}
    #kl-offline .klo-btn:active{transform:translateY(3px);box-shadow:0 1px 0 rgb(var(--kl-on-info-container))}
    #kl-offline .klo-btn:disabled{opacity:.6;cursor:wait}
    #kl-offline .klo-btn:focus-visible{outline:3px solid rgb(var(--kl-primary));outline-offset:3px}
    #kl-offline.is-restored .klo-card{box-shadow:0 18px 50px rgb(var(--kl-success) / .45)}
    #kl-offline.is-restored .klo-icon{background:rgb(var(--kl-success-container))}
    #kl-offline.is-restored .klo-wifi{stroke:rgb(var(--kl-success))}
    #kl-offline.is-restored .klo-slash{display:none}
    #kl-offline.is-restored .klo-btn{display:none}
    #kl-offline.is-restored .klo-status{color:rgb(var(--kl-success));font-size:15px;font-weight:800}

    /* Child version: bigger, rounder, brighter. */
    #kl-offline.is-child .klo-card{max-width:460px;border-radius:32px;padding:36px 28px 30px;background:linear-gradient(160deg,rgb(var(--kl-surface)) 0%,rgb(var(--kl-background)) 100%);border:6px solid rgb(var(--kl-brand-yellow))}
    #kl-offline.is-child .klo-icon{width:120px;height:120px;background:rgb(var(--kl-info-container));animation:klo-float 2.6s ease-in-out infinite}
    #kl-offline.is-child .klo-icon svg{width:76px;height:76px}
    #kl-offline.is-child .klo-zzz{display:block;animation:klo-zzz 2.2s ease-in-out infinite}
    #kl-offline.is-child .klo-title{font-family:'Inter', system-ui, sans-serif;font-size:28px;font-weight:750;color:rgb(var(--kl-primary))}
    #kl-offline.is-child .klo-body{font-size:17px;font-weight:600}
    #kl-offline.is-child .klo-btn{padding:16px 34px;font-size:18px;border-radius:18px}
    #kl-offline.is-child.is-restored .klo-icon{animation:none}
    #kl-offline.is-child.is-restored .klo-zzz{display:none}

    @keyframes klo-fade{from{opacity:0}to{opacity:1}}
    @keyframes klo-float{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}
    @keyframes klo-zzz{0%,100%{opacity:.25}50%{opacity:1}}
    @media (prefers-reduced-motion:reduce){#kl-offline.is-visible,#kl-offline .klo-icon,#kl-offline .klo-zzz{animation:none!important}}
</style>

<div id="kl-offline" role="alertdialog" aria-modal="true" aria-labelledby="klo-title" aria-describedby="klo-body" class="{{ $isChild ? 'is-child' : '' }}">
    <div class="klo-card">
        <div class="klo-icon" aria-hidden="true">
            <svg viewBox="0 0 64 64" fill="none" stroke-linecap="round" stroke-linejoin="round">
                <g class="klo-wifi" stroke="rgb(var(--kl-primary))" stroke-width="5">
                    <path d="M8 24c13-11 35-11 48 0"/>
                    <path d="M16 33c9-7.5 23-7.5 32 0"/>
                    <path d="M24 42c4.6-3.6 11.4-3.6 16 0"/>
                </g>
                <circle cx="32" cy="51" r="3.2" fill="rgb(var(--kl-primary))"/>
                <path class="klo-slash" d="M10 8l44 48" stroke="rgb(var(--kl-ink))" stroke-width="5"/>
                <text class="klo-zzz" x="42" y="13">z z</text>
            </svg>
        </div>
        <h2 class="klo-title" id="klo-title">{{ $isChild ? __('connection.child_title') : __('connection.title') }}</h2>
        <p class="klo-body" id="klo-body">{{ $isChild ? __('connection.child_body') : __('connection.body') }}</p>
        <p class="klo-status" role="status" aria-live="polite"></p>
        <button type="button" class="klo-btn" data-allow-repeat>{{ __('connection.retry') }}</button>
    </div>
</div>
<script type="application/json" id="kl-offline-config">@json($offlineConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
<script>
(function () {
    var root = document.getElementById('kl-offline');
    var cfgEl = document.getElementById('kl-offline-config');
    if (!root || !cfgEl || window.__kidlinkConnectionWatch) return;
    window.__kidlinkConnectionWatch = true;

    var cfg = JSON.parse(cfgEl.textContent);
    var statusEl = root.querySelector('.klo-status');
    var retryBtn = root.querySelector('.klo-btn');

    var IDLE_MS = 30000;                 // heartbeat while everything is fine
    var RETRY_STEPS = [3, 5, 8, 10];     // seconds between retries while offline
    var TIMEOUT_MS = 6000;               // a ping slower than this counts as failed
    var RESTORED_MS = 1400;              // how long "back online" stays on screen

    var nativeFetch = window.fetch.bind(window);
    var offline = false;
    var checking = false;
    var attempt = 0;
    var timer = null;
    var countdown = null;
    var hideTimer = null;

    function setStatus(text) { statusEl.textContent = text || ''; }
    function clearTimers() { clearTimeout(timer); clearInterval(countdown); timer = countdown = null; }

    function show() {
        clearTimeout(hideTimer);
        root.classList.remove('is-restored');
        root.classList.add('is-visible');
        retryBtn.disabled = false;
        if (document.activeElement !== retryBtn) { try { retryBtn.focus({ preventScroll: true }); } catch (e) {} }
    }

    function hide() {
        root.classList.remove('is-visible', 'is-restored');
        setStatus('');
    }

    function goOffline() {
        if (!offline) {
            offline = true;
            attempt = 0;
            show();
            window.dispatchEvent(new CustomEvent('kidlink:offline'));
        }
        scheduleRetry();
    }

    function goOnline() {
        if (!offline) return;
        offline = false;
        attempt = 0;
        clearTimers();
        root.classList.add('is-restored');
        setStatus(cfg.text.backOnline);
        window.dispatchEvent(new CustomEvent('kidlink:online'));
        clearTimeout(hideTimer);
        hideTimer = setTimeout(hide, RESTORED_MS);
        scheduleIdle();
    }

    function scheduleIdle() {
        clearTimers();
        timer = setTimeout(function () {
            if (document.visibilityState === 'visible') check(); else scheduleIdle();
        }, IDLE_MS);
    }

    function scheduleRetry() {
        clearTimers();
        var seconds = RETRY_STEPS[Math.min(attempt, RETRY_STEPS.length - 1)];
        var left = seconds;
        setStatus(cfg.text.retryIn.replace(':seconds', left));
        countdown = setInterval(function () {
            left -= 1;
            if (left > 0) setStatus(cfg.text.retryIn.replace(':seconds', left));
        }, 1000);
        timer = setTimeout(function () { attempt += 1; check(); }, seconds * 1000);
    }

    // Any answer from the server, even an error page, proves we are connected.
    function ping() {
        var controller = typeof AbortController === 'function' ? new AbortController() : null;
        var abort = setTimeout(function () { if (controller) controller.abort(); }, TIMEOUT_MS);
        return nativeFetch(cfg.ping + (cfg.ping.indexOf('?') === -1 ? '?' : '&') + 't=' + Date.now(), {
            method: 'GET',
            cache: 'no-store',
            credentials: 'omit',
            signal: controller ? controller.signal : undefined,
        }).then(function () { clearTimeout(abort); return true; },
                function () { clearTimeout(abort); return false; });
    }

    function check() {
        if (checking) return;
        checking = true;
        clearTimers();
        if (offline) { setStatus(cfg.text.checking); retryBtn.disabled = true; }

        ping().then(function (ok) {
            checking = false;
            retryBtn.disabled = false;
            if (ok) { offline ? goOnline() : scheduleIdle(); }
            else { goOffline(); }
        });
    }

    retryBtn.addEventListener('click', function () { check(); });

    // The browser knows for certain when the adapter itself is down.
    window.addEventListener('offline', goOffline);
    window.addEventListener('online', check);
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') check();
    });

    // A failed request is only a hint: confirm it with the health ping before
    // putting a screen over the page.
    window.fetch = function (input, init) {
        return nativeFetch(input, init).catch(function (error) {
            // fetch rejects with a TypeError when the network itself failed.
            if (error && error.name === 'TypeError') { setTimeout(check, 0); }
            throw error;
        });
    };

    // While offline, never start a navigation: the browser would replace the
    // page with its own error screen.
    function block(event) {
        if (!offline) return;
        event.preventDefault();
        event.stopImmediatePropagation();
    }
    document.addEventListener('click', function (event) {
        var link = event.target.closest && event.target.closest('a[href]');
        if (link) block(event);
    }, true);
    document.addEventListener('submit', block, true);

    if (navigator.onLine === false) goOffline(); else scheduleIdle();
})();
</script>
