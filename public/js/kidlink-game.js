// Runs the play clock, hints, and completion card shared by the games.
(function () {
    'use strict';

    if (window.KidLinkGame) {
        return;
    }

    var cfg = window.KidLinkGameConfig || {};
    var text = cfg.text || {};
    var hintDelay = cfg.hint_after_seconds * 1000;

    function fill(template, vars) {
        var out = String(template == null ? '' : template);
        Object.keys(vars || {}).forEach(function (key) {
            out = out.split(':' + key).join(String(vars[key]));
        });
        return out;
    }

    function $(selector) {
        return document.querySelector(selector);
    }

    /* ------------------------------------------------------------------ */
    /* Play time                                                           */
    /* ------------------------------------------------------------------ */

    var activeMs = 0;
    var lastTick = Date.now();
    var clockRunning = !document.hidden;

    function tickClock() {
        var now = Date.now();
        if (clockRunning) {
            activeMs += now - lastTick;
        }
        lastTick = now;
    }

    document.addEventListener('visibilitychange', function () {
        tickClock();
        clockRunning = !document.hidden;
    });

    function elapsed() {
        tickClock();
        // A finished level never took 0 seconds, and 0 reads as "not recorded".
        return Math.max(1, Math.round(activeMs / 1000));
    }

    function formatTime(seconds) {
        seconds = Math.max(0, Math.round(seconds));
        if (seconds >= 60) {
            return Math.floor(seconds / 60) + 'm ' + ('0' + (seconds % 60)).slice(-2) + 's';
        }
        return seconds + 's';
    }

    /* ------------------------------------------------------------------ */
    /* Hints                                                               */
    /* ------------------------------------------------------------------ */

    var finished = false;
    var probe = null;
    var lastActivity = Date.now();
    var pointerIsDown = false;
    var pointerDownAt = 0;
    var hintLevel = 0;
    var hintSignature = null;
    var shaken = [];

    var SHAKE_FRAMES = [
        { translate: '0 0', rotate: '0deg', offset: 0 },
        { translate: '-6px 0', rotate: '-6deg', offset: 0.15 },
        { translate: '6px -3px', rotate: '6deg', offset: 0.3 },
        { translate: '-5px 0', rotate: '-4deg', offset: 0.45 },
        { translate: '5px -2px', rotate: '4deg', offset: 0.6 },
        { translate: '-3px 0', rotate: '-2deg', offset: 0.75 },
        { translate: '3px 0', rotate: '2deg', offset: 0.9 },
        { translate: '0 0', rotate: '0deg', offset: 1 },
    ];

    function prefersReducedMotion() {
        return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    function clearShake() {
        shaken.forEach(function (entry) {
            entry.el.classList.remove('kl-hint');
            if (entry.animation) {
                entry.animation.cancel();
            }
        });
        shaken = [];
    }

    // The shake uses the Web Animations API on the individual translate/rotate
    // properties, so it adds to an element's own transform and CSS animation
    // (positioned circles and letters, pop-in) instead of replacing them.
    function shake(elements) {
        clearShake();
        elements.forEach(function (el) {
            if (!el) {
                return;
            }
            var animation = null;
            if (el.animate && !prefersReducedMotion()) {
                try {
                    animation = el.animate(SHAKE_FRAMES, { duration: 900, iterations: 3, easing: 'ease-in-out' });
                } catch (error) {
                    animation = null;
                }
            }
            el.classList.add('kl-hint');
            shaken.push({ el: el, animation: animation });
        });
    }

    // Gives the child a hint through the shared mascot.
    function mascotSay(message) {
        var buddy = window.KidLinkMascot;
        if (buddy && typeof buddy.say === 'function') {
            buddy.say(message);
        }
    }

    function mascotRest() {
        var buddy = window.KidLinkMascot;
        if (buddy && buddy.state === 'hint') {
            buddy.setState('start');
        }
    }

    function noteActivity() {
        lastActivity = Date.now();
        if (shaken.length) {
            clearShake();
            mascotRest();
        }
    }

    ['pointerdown', 'keydown', 'touchstart'].forEach(function (name) {
        document.addEventListener(name, function (event) {
            if (name === 'pointerdown') {
                pointerIsDown = true;
                pointerDownAt = Date.now();
            }
            noteActivity();
        }, true);
    });

    ['pointerup', 'pointercancel', 'touchend'].forEach(function (name) {
        document.addEventListener(name, function () {
            pointerIsDown = false;
            lastActivity = Date.now();
        }, true);
    });

    // Something else already has the child's attention: do not pile a hint on top.
    function somethingIsOpen() {
        var intro = document.getElementById('kl-tut-intro');
        return !!(intro && intro.classList.contains('is-open')) || !!$('.swal2-container');
    }

    // Checks for enough inactive time to offer the level's automatic hint.
    function checkIdle() {
        var holding = pointerIsDown && Date.now() - pointerDownAt < 10000;
        if (finished || cfg.practice || document.hidden || holding || typeof probe !== 'function') {
            return;
        }
        if (somethingIsOpen()) {
            lastActivity = Date.now();
            return;
        }
        if (Date.now() - lastActivity >= hintDelay) {
            showHint(false);
        }
    }

    // Highlights the current hint and optionally speaks its clue.
    function showHint(manual) {
        lastActivity = Date.now();
        if (finished || typeof probe !== 'function') {
            return;
        }

        var hint;
        try {
            hint = probe();
        } catch (error) {
            return;
        }
        if (!hint || !hint.els || !hint.els.length) {
            return;
        }

        var signature = String(hint.round);
        if (signature !== hintSignature) {
            hintSignature = signature;
            hintLevel = 0;
        }

        shake((hint.cues || []).concat(hint.els));

        if (manual || cfg.mascot_clue) {
            var clues = hint.clues && hint.clues.length ? hint.clues : [text.buddy_hint || ''];
            var clue = clues[Math.min(hintLevel++, clues.length - 1)];
            if (clue) {
                mascotSay(clue);
                if (typeof window.setFeedback === 'function') {
                    window.setFeedback(clue, 'rgb(var(--kl-brand-purple))');
                }
            }
        }
    }

    // Connects the scored stage's help button after the page has rendered.
    document.addEventListener('DOMContentLoaded', function () {
        var button = document.getElementById('kl-show-me');
        if (button) {
            // Offers the hint immediately when the child asks for it.
            button.addEventListener('click', function () { showHint(true); });
        }
    });

    setInterval(checkIdle, 500);

    /** The clue list for a game's hint key, with :placeholders filled in. */
    function clues(key, vars) {
        var list = (cfg.hints || {})[key] || [];
        return list.map(function (line) {
            return fill(line, vars);
        });
    }

    /* ------------------------------------------------------------------ */
    /* Level complete                                                      */
    /* ------------------------------------------------------------------ */

    var STYLE_ID = 'kl-finish-style';

    // Installs the shared completion and hint styles.
    function injectStyle() {
        if (document.getElementById(STYLE_ID)) {
            return;
        }
        var style = document.createElement('style');
        style.id = STYLE_ID;
        style.textContent =
            '.kl-finish{position:fixed;inset:0;z-index:950;display:flex;align-items:center;justify-content:center;padding:16px;' +
            'background:rgb(var(--kl-surface-muted) / .94);backdrop-filter:blur(3px);animation:klFinishFade .25s ease}' +
            '.kl-finish__card{background:rgb(var(--kl-surface));border:1px solid rgb(var(--kl-border) / .35);border-radius:24px;padding:24px 32px;text-align:center;width:min(100%,440px);max-height:100%;overflow:auto;' +
            'box-shadow:0 24px 60px rgb(var(--kl-ink) / .15);animation:klFinishPop .35s cubic-bezier(.2,1.2,.4,1);font-family:Inter,system-ui,sans-serif}' +
            '.kl-finish__icon{font-size:3rem;line-height:1;margin-bottom:10px;color:rgb(var(--kl-primary))}' +
            '.kl-finish__art{display:block;width:100px;height:100px;object-fit:contain;margin:0 auto}' +
            '.kl-finish__title{font-weight:750;font-size:1.6rem;color:rgb(var(--kl-ink));margin:0 0 4px}' +
            '.kl-finish__sub{color:rgb(var(--kl-ink-muted));margin:0 0 4px}' +
            '.kl-finish__stats{margin:12px 0 4px}' +
            '.kl-finish__stats p{margin:2px 0;color:rgb(var(--kl-ink-muted))}' +
            '.kl-finish__stats .kl-finish__perfect{color:rgb(var(--kl-success));font-weight:800}' +
            '.kl-finish__points{margin:10px 0 4px;color:rgb(var(--kl-primary));font-weight:800;font-size:1.1rem}' +
            '.kl-finish__status{min-height:22px;margin:4px 0 12px;font-size:.9rem;font-weight:700;color:rgb(var(--kl-ink-muted))}' +
            '.kl-finish__status.is-ok{color:rgb(var(--kl-success))}.kl-finish__status.is-bad{color:rgb(var(--kl-danger))}' +
            '.kl-finish__spinner{display:inline-block;width:12px;height:12px;margin-right:6px;vertical-align:-1px;border-radius:50%;' +
            'border:2px solid rgb(var(--kl-border) / .45);border-top-color:rgb(var(--kl-primary));animation:klSpin .7s linear infinite}' +
            '.kl-finish__buttons{display:flex;flex-wrap:wrap;justify-content:center;gap:10px}' +
            '.kl-finish__btn{border:1px solid rgb(var(--kl-border) / .65);background:rgb(var(--kl-surface));color:rgb(var(--kl-ink));padding:10px 18px;border-radius:12px;' +
            'font-weight:800;font-size:1rem;cursor:pointer;transition:transform .15s ease,border-color .15s ease,color .15s ease}' +
            '.kl-finish__btn:hover{border-color:rgb(var(--kl-primary));color:rgb(var(--kl-primary))}' +
            '.kl-finish__btn:active{transform:scale(.97)}' +
            '.kl-finish__btn--primary{background:rgb(var(--kl-primary));border-color:rgb(var(--kl-primary));color:rgb(var(--kl-on-primary))}' +
            '.kl-finish__btn--primary:hover{filter:brightness(.92);color:rgb(var(--kl-on-primary))}' +
            '.kl-finish__btn[disabled]{opacity:.6;cursor:progress}' +
            '@keyframes klFinishFade{from{opacity:0}to{opacity:1}}' +
            '@keyframes klFinishPop{from{opacity:0;transform:scale(.9) translateY(10px)}to{opacity:1;transform:none}}' +
            '@keyframes klSpin{to{transform:rotate(360deg)}}' +
            '@media(prefers-reduced-motion:reduce){.kl-finish,.kl-finish__card{animation:none}}' +
            '.kl-hint{outline:4px solid rgb(var(--kl-focus));outline-offset:3px}';
        document.head.appendChild(style);
    }

    injectStyle();

    function el(tag, className, content) {
        var node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (content != null) {
            node.textContent = content;
        }
        return node;
    }

    /**
     * A paragraph whose text may carry <b>...</b> emphasis (the translations
     * use it for the numbers). Built from DOM nodes rather than innerHTML, so
     * the bold renders but nothing else in the string is ever treated as markup.
     */
    function richLine(content) {
        var node = document.createElement('p');
        String(content == null ? '' : content).split(/(<b>.*?<\/b>)/i).forEach(function (part) {
            if (!part) {
                return;
            }
            var bold = /^<b>(.*)<\/b>$/i.exec(part);
            if (bold) {
                var strong = document.createElement('b');
                strong.textContent = bold[1];
                node.appendChild(strong);
            } else {
                node.appendChild(document.createTextNode(part));
            }
        });
        return node;
    }

    /** Same formula as LevelCompletionRecorder::percentage(): mistakes count as extra attempts. */
    function accuracy(score, total, mistakes) {
        var attempts = total + mistakes;
        return attempts > 0 ? Math.round((score / attempts) * 100) : 0;
    }

    // Plays the same mascot and audio feedback for both answer outcomes in every game.
    function answer(isCorrect) {
        if (finished) return;
        var state = isCorrect ? 'correct' : 'wrong';
        window.KidLinkMascot?.react(state);
        window.KidLinkAudio?.[state]();
    }

    // Builds the completion illustration from the child's buddy artwork.
    function completionArt(buddy, fallback) {
        if (!buddy?.completionArt) {
            var glyph = el('i', 'ico ico-' + fallback);
            glyph.setAttribute('aria-hidden', 'true');
            return glyph;
        }
        var art = el('img', 'kl-finish__art');
        art.alt = '';
        art.src = buddy.completionArt;
        return art;
    }

    // Shows the completion card and waits for the server before offering advancement.
    function finish(options) {
        if (finished) {
            return;
        }
        finished = true;
        window.KidLinkAudio?.levelComplete();
        clearShake();
        var buddy = window.KidLinkMascot;
        buddy?.setState('next');

        options = options || {};
        var score = Number(options.score) || 0;
        var total = Number(options.total) || score;
        var mistakes = Number(options.mistakes) || 0;
        var seconds = elapsed();
        var urls = cfg.urls || {};
        var fin = text.finish || {};

        var overlay = el('div', 'kl-finish');
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        var card = el('div', 'kl-finish__card');
        overlay.appendChild(card);

        var icon = el('div', 'kl-finish__icon');
        icon.appendChild(completionArt(buddy, cfg.practice ? 'graduation-cap' : (options.icon || 'trophy')));
        card.appendChild(icon);

        var levelTitle = fill(text.level_num_complete, { level: cfg.level });
        card.appendChild(el('h2', 'kl-finish__title', cfg.practice ? text.practice_complete : (options.heading || levelTitle)));
        if (!cfg.practice && options.heading) {
            card.appendChild(el('p', 'kl-finish__sub', levelTitle));
        }

        var points = el('p', 'kl-finish__points');
        if (!cfg.practice) {
            var stats = el('div', 'kl-finish__stats');
            var finalScore = Math.min(100, Math.max(0, accuracy(score, total, mistakes)));
            stats.appendChild(richLine(fill(text.score_line, { score: score, total: total })));
            if (mistakes > 0) {
                stats.appendChild(richLine(fill(text.mistakes_line, { count: mistakes })));
            } else {
                stats.appendChild(el('p', 'kl-finish__perfect', fin.perfect));
            }
            stats.appendChild(richLine(fill(text.final_score, { score: finalScore })));
            stats.appendChild(richLine(fill(fin.accuracy_line, { percent: finalScore })));
            stats.appendChild(richLine(fill(fin.time_line, { time: formatTime(seconds) })));
            card.appendChild(stats);
            card.appendChild(points);
        }

        var status = el('p', 'kl-finish__status');
        status.setAttribute('role', 'status');
        card.appendChild(status);

        var buttons = el('div', 'kl-finish__buttons');
        var mapBtn = button(text.back_to_map, urls.stage);
        var homeBtn = button(text.home, urls.home);
        var nextBtn = button(text.next_level, urls.next, true);
        var replayBtn = button(text.play_again, window.location.href, true);
        var retryBtn = button(fin.retry, null, true);
        buttons.append(mapBtn, homeBtn, nextBtn, replayBtn, retryBtn);
        var speaker = document.getElementById('kidlink-audio-toggle');
        if (speaker) buttons.appendChild(speaker);

        nextBtn.hidden = replayBtn.hidden = retryBtn.hidden = true;
        card.appendChild(buttons);
        document.body.appendChild(overlay);

        // Updates visible actions after the result has been saved or rejected.
        function settle(data, errorMessage) {
            mapBtn.disabled = homeBtn.disabled = false;
            retryBtn.hidden = !!data;
            var unlocked = !!(data && data.unlocked);
            if (urls.next && unlocked && data.newly_unlocked) window.KidLinkAudio?.unlock();
            nextBtn.hidden = !(urls.next && unlocked);
            replayBtn.hidden = !(data && (cfg.practice || (urls.next && !unlocked)));

            status.className = 'kl-finish__status' + (data ? ' is-ok' : ' is-bad');
            status.textContent = data
                ? ((!cfg.practice && urls.next && !unlocked) ? text.retry_to_unlock : (cfg.practice ? '' : fin.saved))
                : (errorMessage || fin.save_failed);
            if (!cfg.practice && data) {
                var earned = Number(data.points_earned) || 0;
                points.textContent = earned > 0 ? fill(text.points_earned, { count: earned }) : (fin.no_new_points || '');
            }
        }

        // Posts this stage to its own Practice or scored endpoint.
        function save() {
            mapBtn.disabled = homeBtn.disabled = true;
            retryBtn.hidden = true;
            status.className = 'kl-finish__status';
            status.replaceChildren(el('span', 'kl-finish__spinner'), document.createTextNode(cfg.practice ? text.saving_practice : fin.saving));

            var token = $('meta[name="csrf-token"]');
            var body = cfg.practice ? { score: score } : { score: score, mistakes: mistakes, time_taken: seconds };

            fetch(urls.submit, {
                method: 'POST',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token ? token.content : '',
                    'Accept': 'application/json',
                },
                body: JSON.stringify(body),
            })
                // Reads the response before updating the completion actions.
                .then(function (response) {
                    // Uses server-confirmed unlock and award fields.
                    return response.json().then(function (data) {
                        settle(response.ok ? data : null, data.message);
                    });
                })
                // Keeps the card open with a save retry on network errors.
                .catch(function () {
                    settle(null, text.save_unavailable);
                });
        }

        retryBtn.addEventListener('click', save);
        save();
    }

    // Builds a completion action with the optional destination URL.
    function button(label, url, primary) {
        var btn = el('button', 'kl-finish__btn' + (primary ? ' kl-finish__btn--primary' : ''), label);
        btn.type = 'button';
        if (url) {
            // Opens the destination selected by the child.
            btn.addEventListener('click', function () { window.location.href = url; });
        }
        return btn;
    }

    window.KidLinkGame = {
        config: cfg,
        elapsed: elapsed,
        hints: function (fn) {
            probe = fn;
        },
        clues: clues,
        answer: answer,
        finish: finish,
    };
})();
