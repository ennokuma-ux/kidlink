// Renders optional swatch labels and connects the color prompt to speech synthesis.
(() => {
    const prompt = document.getElementById('color-prompt');
    let promptText = prompt.dataset.ready;

    // Reads the current prompt in the page language.
    function speak() {
        if (!window.speechSynthesis || !window.SpeechSynthesisUtterance) return;
        const utterance = new SpeechSynthesisUtterance(promptText);
        utterance.lang = prompt.dataset.language;
        window.speechSynthesis.cancel();
        window.speechSynthesis.speak(utterance);
    }

    // Adds the distinct pattern and localized name when the child's helper is on.
    function decorate(element, swatch) {
        element.setAttribute('aria-label', swatch.name);
        if (!swatch.pattern) return;
        element.dataset.colorPattern = swatch.pattern;
        const label = document.createElement('span');
        label.className = 'kl-color-label';
        label.textContent = swatch.name;
        element.appendChild(label);
    }

    // Updates the spoken prompt as the target swatch changes.
    function setPrompt(swatch) {
        promptText = swatch ? prompt.dataset.template.replace(':color', swatch.name) : prompt.dataset.ready;
        prompt.title = promptText;
    }

    prompt.addEventListener('click', speak);
    window.KidLinkColors = { decorate, setPrompt };
})();
