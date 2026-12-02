// Shares the paginated request state between account and CDW pickers.
window.pagedAccountSearch = function pagedAccountSearch(endpoint, query, immediate) {
    return {
        search: '',
        options: [],
        next: null,
        searched: false,
        loading: false,
        failed: false,
        requestNumber: 0,

        // Loads the first page automatically for pickers that open with results.
        init() {
            if (immediate) this.load();
        },

        // Clears results and discards in-flight responses when the edited account changes.
        resetSearch() {
            ++this.requestNumber;
            this.search = '';
            this.options = [];
            this.next = null;
            this.searched = false;
            this.loading = false;
            this.failed = false;
        },

        // Replaces the search results or appends the next page when requested.
        async load(nextPage = null) {
            const request = ++this.requestNumber;
            const url = nextPage ?? new URL(endpoint, window.location.origin);
            if (nextPage === null) {
                url.searchParams.set(query, this.search);
                this.next = null;
                this.options = [];
            }
            this.searched = true;
            this.loading = true;
            this.failed = false;

            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error();

                const page = await response.json();
                if (request === this.requestNumber) {
                    this.options = this.options.concat(page.data);
                    this.next = page.next_page_url;
                }
            } catch {
                if (request === this.requestNumber) this.failed = true;
            } finally {
                if (request === this.requestNumber) this.loading = false;
            }
        },
    };
};

// Keeps the CDW assignment while paging through eligible workers.
window.schoolYearCdwPicker = function schoolYearCdwPicker(endpoint, selected) {
    return { ...window.pagedAccountSearch(endpoint, 'search', true), selected };
};

// Preserves chosen accounts across searches and accepts the edit form's saved choices.
window.adminAccountPicker = function adminAccountPicker(endpoint, selected, multiple) {
    return {
        ...window.pagedAccountSearch(endpoint, 'q', false),
        selected,

        // Replaces the selection when a new account is opened.
        reset(choices) {
            this.resetSearch();
            this.selected = choices;
        },

        // Checks whether a result is already selected.
        includes(id) {
            return this.selected.some(choice => choice.id === id);
        },

        // Adds a choice or removes it if already selected.
        toggle(choice) {
            if (this.includes(choice.id)) {
                this.selected = this.selected.filter(selected => selected.id !== choice.id);
            } else {
                this.selected = multiple ? [...this.selected, choice] : [choice];
            }
        },
    };
};
