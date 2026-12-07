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

// Number fields: a mouse-wheel scroll over a focused field must not silently change a quantity.
document.addEventListener('wheel', (event) => {
    const el = event.target;
    if (el instanceof HTMLInputElement && el.type === 'number' && el === document.activeElement) {
        el.blur();
    }
}, { passive: true });

// <form data-submit-once>: block double submits; the clicked button shows its data-busy text.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-submit-once') || event.defaultPrevented) {
        return;
    }
    if (form.dataset.submitting) {
        event.preventDefault();
        return;
    }
    form.dataset.submitting = '1';
    const button = event.submitter;
    if (button instanceof HTMLButtonElement) {
        // Disable after the browser has read the submitter, so its name/formaction still apply.
        setTimeout(() => {
            button.disabled = true;
            if (button.dataset.busy) {
                button.dataset.label = button.textContent;
                button.textContent = button.dataset.busy;
            }
        }, 0);
    }
});
// Back/forward cache can restore a page with the form still marked as submitting.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitting]').forEach((form) => {
        delete form.dataset.submitting;
        form.querySelectorAll('button[disabled]').forEach((b) => {
            b.disabled = false;
            if (b.dataset.label) {
                b.textContent = b.dataset.label;
            }
        });
    });
});

// After a failed submit, bring the error summary (or the first invalid field) into view.
document.addEventListener('DOMContentLoaded', () => {
    const target = document.querySelector('[data-error-summary]');
    if (target) {
        target.scrollIntoView({ block: 'center' });
    }
    // Phone menu: keep the current page visible in the horizontally scrolling nav.
    document.querySelector('[data-mobile-nav] [aria-current="page"]')?.scrollIntoView({ inline: 'center', block: 'nearest' });
});

/*
 * Searchable select. Wraps a native <select> (kept in the DOM for forms, wire:model, x-model and
 * validation) with a button that opens a filtered list. Tajik letters match their Russian
 * look-alikes, so "хисор" finds "Ҳисор".
 */
const FOLD = { 'ҳ': 'х', 'ӣ': 'и', 'ҷ': 'ч', 'қ': 'к', 'ғ': 'г', 'ӯ': 'у', 'ё': 'е', 'й': 'и' };
const fold = (text) => text.toLowerCase().replace(/[ҳӣҷқғӯёй]/g, (c) => FOLD[c]).replace(/[«»"'“”]/g, '');

document.addEventListener('alpine:init', () => {
    window.Alpine.data('searchSelect', () => ({
        open: false,
        query: '',
        active: 0,
        options: [],
        label: '',
        empty: true,
        invalid: false,

        init() {
            const select = this.$refs.select;
            this.readOptions();
            this.$nextTick(() => this.sync());
            select.addEventListener('change', () => this.sync());
            select.addEventListener('invalid', () => {
                this.invalid = true;
                this.$refs.button.focus();
            });
            // Livewire may change the value or the options while re-rendering.
            window.addEventListener('search-select:sync', () => { this.readOptions(); this.sync(); });
            // The list is positioned against the viewport so table wrappers with overflow cannot clip it.
            const reposition = () => { if (this.open) this.place(); };
            window.addEventListener('resize', reposition);
            window.addEventListener('scroll', reposition, true);
        },

        readOptions() {
            this.options = Array.from(this.$refs.select.options).map((o) => ({ value: o.value, text: o.text.trim(), key: fold(o.text) }));
        },

        sync() {
            const option = this.$refs.select.selectedOptions[0];
            this.label = option ? option.text.trim() : '';
            this.empty = !option || option.value === '';
            if (!this.empty) {
                this.invalid = false;
            }
        },

        get filtered() {
            const words = fold(this.query).split(/\s+/).filter(Boolean);
            if (!words.length) {
                return this.options;
            }
            return this.options.filter((o) => o.value !== '' && words.every((w) => o.key.includes(w)));
        },

        toggle() {
            this.open ? this.close() : this.show();
        },

        // Typing a letter on the closed control opens it and starts the search with that letter.
        typeAhead(event) {
            if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey && event.key !== ' ') {
                event.preventDefault();
                if (this.open) {
                    this.query += event.key;
                    this.$refs.search.focus();
                } else {
                    this.show(event.key);
                }
            }
        },

        place() {
            const rect = this.$refs.button.getBoundingClientRect();
            const panel = this.$refs.panel;
            const width = Math.max(rect.width, Math.min(288, window.innerWidth - 16));
            const left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8));
            const below = window.innerHeight - rect.bottom;
            const height = panel.offsetHeight || 340;
            panel.style.left = `${left}px`;
            panel.style.width = `${width}px`;
            if (below < height + 8 && rect.top > below) {
                panel.style.top = '';
                panel.style.bottom = `${window.innerHeight - rect.top + 4}px`;
            } else {
                panel.style.bottom = '';
                panel.style.top = `${rect.bottom + 4}px`;
            }
        },

        show(initialQuery = '') {
            if (this.$refs.select.disabled) {
                return;
            }
            this.readOptions();
            this.query = initialQuery;
            this.open = true;
            const current = this.filtered.findIndex((o) => o.value === this.$refs.select.value);
            this.active = Math.max(0, current);
            this.$nextTick(() => {
                this.place();
                this.$refs.search.focus();
                this.scrollToActive();
            });
        },

        close(focusButton = false) {
            this.open = false;
            if (focusButton) {
                this.$refs.button.focus();
            }
        },

        move(step) {
            const count = this.filtered.length;
            if (!count) {
                return;
            }
            this.active = (this.active + step + count) % count;
            this.$nextTick(() => this.scrollToActive());
        },

        scrollToActive() {
            this.$refs.list?.querySelector('[data-active="true"]')?.scrollIntoView({ block: 'nearest' });
        },

        chooseActive() {
            const option = this.filtered[this.active];
            if (option) {
                this.choose(option);
            }
        },

        choose(option) {
            const select = this.$refs.select;
            const changed = select.value !== option.value;
            select.value = option.value;
            this.sync();
            this.close(true);
            if (changed) {
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        },
    }));
});

// Tell searchable selects to re-read their <select> after Livewire updates the page.
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ succeed }) => {
        succeed(() => requestAnimationFrame(() => window.dispatchEvent(new Event('search-select:sync'))));
    });
});

// Shared with Alpine expressions (e.g. the tracker's name filter).
window.foldText = fold;
window.matchesSearch = (text, query) => {
    const haystack = fold(text);
    return fold(query).split(/\s+/).filter(Boolean).every((w) => haystack.includes(w));
};
