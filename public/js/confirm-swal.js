// Registers SweetAlert confirmation for forms marked with data-confirm.
(function () {
    'use strict';

    // Submits the original form only after the user confirms.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.matches || !form.hasAttribute('data-confirm') || form.dataset.confirmed === '1') return;

        e.preventDefault();

        if (!window.Swal) {
            if (window.confirm(form.dataset.confirm)) { form.dataset.confirmed = '1'; form.submit(); }
            return;
        }

        Swal.fire({
            icon: 'warning',
            title: form.dataset.confirmTitle || '',
            text: form.dataset.confirm,
            showCancelButton: true,
            confirmButtonText: form.dataset.confirmYes || 'OK',
            cancelButtonText: form.dataset.confirmNo || 'Cancel',
            confirmButtonColor: 'rgb(var(--kl-danger))',
            cancelButtonColor: 'rgb(var(--kl-ink-muted))',
            customClass: { confirmButton: 'kl-touch kl-focus', cancelButton: 'kl-touch kl-focus' },
            reverseButtons: true,
            focusCancel: true
        }).then(
            // Continues submission when the confirmation button was chosen.
            function (result) {
                if (result.isConfirmed) {
                    form.dataset.confirmed = '1';
                    form.submit();
                }
            }
        );
    });
})();
