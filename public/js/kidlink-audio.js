// Plays the allowed game audio after a child interacts with the page.
(() => {
    const configNode = document.getElementById('kidlink-audio-config');
    const toggle = document.getElementById('kidlink-audio-toggle');
    const config = JSON.parse(configNode.textContent);
    const preferenceKey = 'kidlink.audioMuted';
    let muted = !config.startsOn;
    let activated = false;
    let track = null;
    let fadeFrame = 0;
    let effect = null;
    let effectSource = null;
    let pendingEffect = null;
    let unlockAfterEffect = false;
    let context = null;
    let toneOutput = null;

    try {
        const preference = localStorage.getItem(preferenceKey);
        if (preference !== null) muted = preference === '1';
    } catch {
    }

    // Reflects the device preference in the speaker icon and its pressed state.
    function updateToggle() {
        toggle.setAttribute('aria-pressed', String(muted));
        toggle.querySelector('[data-sound-on]').style.display = muted ? 'none' : '';
        toggle.querySelector('[data-sound-off]').style.display = muted ? '' : 'none';
    }

    // Checks the playback conditions shared by music and effects.
    function canPlay() {
        return activated && !muted && !document.hidden;
    }

    // Raises the looping track from silence to its configured volume.
    function fadeIn(player) {
        const started = performance.now();
        const duration = config.music.fadeMs;
        const volume = config.music.volume;

        // Applies the next fade step while the same track is still playing.
        function frame(now) {
            if (player !== track || player.paused || !canPlay()) return;
            const progress = duration > 0 ? Math.min((now - started) / duration, 1) : 1;
            player.volume = volume * progress;
            if (progress < 1) fadeFrame = requestAnimationFrame(frame);
        }

        fadeFrame = requestAnimationFrame(frame);
    }

    // Starts or resumes the only topic track supplied by the server.
    function music(topic) {
        if (topic !== config.topic || !config.music || !canPlay()) return;
        if (!track) {
            track = new Audio(config.music.src);
            track.loop = true;
        }
        if (!track.paused) return;

        const player = track;
        player.volume = 0;
        cancelAnimationFrame(fadeFrame);
        player.play().then(
            // Starts the fade once playback is ready.
            () => fadeIn(player),
            // Leaves the track ready for a later interaction if playback is blocked.
            () => {},
        );
    }

    // Pauses the loop and cancels its fade while keeping its playback position.
    function stopMusic() {
        cancelAnimationFrame(fadeFrame);
        track?.pause();
    }

    // Stops the current recording; only one feedback recording plays at a time.
    function stopEffect() {
        if (!effect) return;
        effect.onended = null;
        effect.pause();
        unlockAfterEffect = false;
    }

    // Plays an enabled recording from its beginning at the requested volume.
    function playEffect(source, volume) {
        if (!source || muted || document.hidden) return;
        if (!activated) {
            pendingEffect = { source, volume };
            return;
        }
        stopEffect();
        effect ??= new Audio();
        if (effectSource !== source) effect.src = source;
        effectSource = source;
        effect.volume = volume;
        effect.currentTime = 0;

        // Plays the unlock tone after the completion recording has finished.
        const afterPlayback = () => {
            const shouldUnlock = unlockAfterEffect;
            stopEffect();
            if (shouldUnlock) tone('unlock');
        };
        effect.onended = afterPlayback;
        // Leaves feedback usable after a browser rejects a recording.
        effect.play().catch(() => {
            if (effect.onended === afterPlayback) afterPlayback();
        });
    }

    // Creates the effects bus and unlocks synthesis during a child interaction.
    function resumeTones() {
        const AudioContext = window.AudioContext || window.webkitAudioContext;
        if (!config.effects || !AudioContext) return;
        if (!context) {
            context = new AudioContext();
            toneOutput = context.createGain();
            toneOutput.gain.value = config.effects.volume;
            toneOutput.connect(context.destination);
        }
        if (context.state === 'suspended') {
            // Keeps recorded effects available if synthesis cannot resume.
            context.resume().catch(() => {});
        }
    }

    // Synthesizes a short note sequence on the effects bus.
    function tone(name) {
        const settings = config.effects?.tones[name];
        if (!settings || !context || !canPlay()) return;
        const now = context.currentTime;

        // Shapes each note with a quick attack and a soft release.
        settings.notes.forEach((frequency, index) => {
            const start = now + settings.seconds * index;
            const end = start + settings.seconds;
            const oscillator = context.createOscillator();
            const envelope = context.createGain();
            oscillator.frequency.value = frequency;
            envelope.gain.setValueAtTime(0, start);
            envelope.gain.linearRampToValueAtTime(settings.gain, start + settings.seconds / 6);
            envelope.gain.exponentialRampToValueAtTime(0.001, end);
            oscillator.connect(envelope).connect(toneOutput);
            oscillator.start(start);
            oscillator.stop(end);
        });
    }

    // Gives the child's first interaction a brief soft cue.
    function tap() {
        tone('tap');
    }

    // Plays one of the configured cheers after a correct answer.
    function correct() {
        const effects = config.effects;
        if (!effects) return;
        const cheers = effects.correct;
        playEffect(cheers[Math.floor(Math.random() * cheers.length)], effects.volume);
    }

    // Plays the retry sound after a wrong answer.
    function wrong() {
        if (config.effects) playEffect(config.effects.wrong, config.effects.volume);
    }

    // Plays the completion sound when the result card opens.
    function levelComplete() {
        if (config.effects) playEffect(config.effects.levelComplete, config.effects.levelCompleteVolume);
    }

    // Celebrates a newly unlocked level without interrupting the completion sound.
    function unlock() {
        if (!canPlay() || !config.effects) return;
        if (effectSource === config.effects.levelComplete && !effect.paused) {
            unlockAfterEffect = true;
        } else {
            tone('unlock');
        }
    }

    // Applies the current visibility and device preference to both channels.
    function syncPlayback() {
        if (toneOutput) toneOutput.gain.value = canPlay() ? config.effects.volume : 0;
        if (canPlay()) {
            music(config.topic);
        } else {
            pendingEffect = null;
            stopMusic();
            stopEffect();
        }
    }

    // Persists mute when storage is available and updates playback immediately.
    function setMuted(value) {
        muted = Boolean(value);
        try {
            localStorage.setItem(preferenceKey, muted ? '1' : '0');
        } catch {
        }
        updateToggle();
        syncPlayback();
    }

    // Starts the enabled channels from a pointer or keyboard activation.
    function activate(event) {
        if (event.type === 'keydown' && !['Enter', ' '].includes(event.key)) return;
        if (event.type === 'pointerdown' && event.pointerType !== 'mouse') return;
        if (event.type === 'pointerup' && event.pointerType === 'mouse') return;
        if (toggle.contains(event.target) || muted) return;
        const first = !activated;
        activated = true;
        resumeTones();
        music(config.topic);
        if (first) tap();
        if (pendingEffect) {
            const { source, volume } = pendingEffect;
            pendingEffect = null;
            playEffect(source, volume);
        }
    }

    // Treats an explicit unmute as an interaction for autoplay purposes.
    function toggleMuted() {
        if (muted) {
            activated = true;
            resumeTones();
        }
        setMuted(!muted);
        if (!muted) tap();
    }

    updateToggle();
    toggle.addEventListener('click', toggleMuted);
    document.addEventListener('pointerdown', activate, true);
    document.addEventListener('pointerup', activate, true);
    document.addEventListener('keydown', activate, true);
    document.addEventListener('visibilitychange', syncPlayback);
    window.addEventListener('pagehide', stopMusic);
    window.addEventListener('pageshow', syncPlayback);
    window.KidLinkAudio = { tap, correct, wrong, levelComplete, unlock, music, stopMusic, setMuted };
})();
