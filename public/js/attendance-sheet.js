{
    const form = document.querySelector('[data-attendance-draft]');

    if (form) {
        const rows = form.querySelectorAll('[data-attendance-row]');
        const progress = form.querySelector('[data-attendance-progress]');
        const meter = form.querySelector('[data-attendance-meter]');
        const pills = form.querySelectorAll('[data-attendance-count]');
        const totalsOutsidePage = new Map();
        for (const pill of pills) {
            totalsOutsidePage.set(pill.dataset.attendanceCount, Number(pill.querySelector('[data-attendance-count-value]').textContent));
        }
        for (const row of rows) {
            const saved = row.dataset.savedStatus;
            if (totalsOutsidePage.has(saved)) {
                totalsOutsidePage.set(saved, totalsOutsidePage.get(saved) - 1);
            }
        }

        // Keeps status counts, progress and supporting inputs in sync with the visible roster's marks.
        const refreshMarks = () => {
            let marked = Number(form.dataset.markedElsewhere);
            const totals = new Map(totalsOutsidePage);

            for (const row of rows) {
                const status = row.querySelector('input[type="radio"]:checked')?.value;
                marked += Number(Boolean(status));
                if (totals.has(status)) {
                    totals.set(status, totals.get(status) + 1);
                }
                row.querySelector('[data-attendance-clear]').disabled = !status;

                for (const details of row.querySelectorAll('[data-attendance-detail]')) {
                    const applicable = details.dataset.attendanceDetail === status;
                    details.classList.toggle('hidden', !applicable);
                    for (const input of details.querySelectorAll('input, textarea')) {
                        input.disabled = !applicable;
                        if (input.dataset.proofRequired !== undefined) {
                            input.required = applicable && input.dataset.proofRequired === 'true';
                        }
                    }
                }
            }

            const label = form.dataset.progressLabel.replace(':marked', marked).replace(':total', form.dataset.total);
            progress.textContent = label;
            meter.value = marked;
            meter.setAttribute('aria-label', label);
            for (const pill of pills) {
                pill.querySelector('[data-attendance-count-value]').textContent = totals.get(pill.dataset.attendanceCount);
            }
        };

        // Sets Present only on visible children who are still unmarked.
        const markEveryonePresent = () => {
            for (const row of rows) {
                if (!row.querySelector('input[type="radio"]:checked')) {
                    row.querySelector(`input[type="radio"][value="${form.dataset.presentValue}"]`).checked = true;
                }
            }
            refreshMarks();
        };

        // Clears a visible mark while leaving marks on other roster pages alone.
        const clearMark = (event) => {
            const row = event.currentTarget.closest('[data-attendance-row]');
            row.querySelector('input[type="radio"]:checked').checked = false;
            refreshMarks();
        };

        for (const controls of form.querySelectorAll('[data-attendance-js]')) {
            controls.classList.remove('hidden');
        }
        for (const control of form.querySelectorAll('[data-attendance-clear]')) {
            control.addEventListener('click', clearMark);
        }
        form.querySelector('[data-attendance-fill]').addEventListener('click', markEveryonePresent);
        form.addEventListener('change', refreshMarks);
        refreshMarks();
    }
}
