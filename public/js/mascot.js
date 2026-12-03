// Runs the timed expression and speech changes for the in-game mascot.
(function () {
    'use strict';

    // Reads a data attribute while allowing the initial image to stand on its own.
    function parse(value) {
        try {
            return JSON.parse(value || '') || {};
        } catch (error) {
            return {};
        }
    }

    // Creates the buddy API and warms the artwork used for instant feedback.
    function createBuddy(element) {
        var expressions = parse(element.dataset.expressions);
        var speech = parse(element.dataset.speech);
        var durations = parse(element.dataset.reactionMs);
        var image = element.querySelector('.kidlink-mascot__img');
        var bubble = element.querySelector('[data-mascot-speech]');
        var state = element.dataset.mascotState;
        var timer;

        // Preloads each distinct expression before a child answers.
        new Set(Object.values(expressions)).forEach(function (path) {
            var art = new Image();
            art.src = path;
        });

        // Cancels the previous reaction and shows the new expression and line.
        function setState(next, message) {
            if (!expressions[next]) return;
            clearTimeout(timer);
            state = next;
            image.src = expressions[next];
            bubble.textContent = message || speech[next] || '';
            element.dataset.mascotState = next;
            element.classList.remove('kidlink-mascot--pop');
            void element.offsetWidth;
            element.classList.add('kidlink-mascot--pop');
        }

        // Shows a brief reaction, with encouragement following a wrong answer.
        function react(next) {
            setState(next);
            // Advances only after the current expression has been shown.
            timer = setTimeout(function () {
                if (next === 'wrong') react('encourage');
                else setState('start');
            }, durations[next]);
        }

        return {
            setState: setState,
            react: react,
            // Shows a one-off hint using the confused expression.
            say: function (message) { setState('hint', message); },
            // Returns the current semantic state for the hint controller.
            get state() { return state; },
            // Supplies the completion card with the same artwork as the buddy.
            get completionArt() { return expressions.next; },
        };
    }

    // Connects the buddy after the server-rendered game markup is ready.
    function boot() {
        var element = document.querySelector('[data-mascot-buddy]');
        if (element) window.KidLinkMascot = createBuddy(element);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
