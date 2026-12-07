// Small behaviours kept out of inline handlers so the Content-Security-Policy can forbid inline script.

// <select data-autosubmit>: submit the filter form as soon as a value is picked.
document.addEventListener('change', (event) => {
    if (event.target instanceof HTMLSelectElement && event.target.hasAttribute('data-autosubmit')) {
        event.target.form?.submit();
    }
});

// <form data-confirm="Question?">: ask before submitting (deletions, replacing rows).
document.addEventListener('submit', (event) => {
    const message = event.target instanceof HTMLFormElement ? event.target.dataset.confirm : undefined;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});
