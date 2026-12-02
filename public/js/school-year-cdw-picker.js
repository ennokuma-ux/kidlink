// Searches eligible CDWs and preserves the selected account across result pages.
window.schoolYearCdwPicker = function schoolYearCdwPicker(endpoint, selected) {
    return {
        selected,
        search: '',
        workers: [],
        next: null,
        loading: true,
        failed: false,
        requestNumber: 0,

        // Starts with the first page of active CDWs.
        init() {
            this.load();
        },

        // Replaces the search results or appends the next page when requested.
        async load(nextPage = null) {
            const request = ++this.requestNumber;
            const url = nextPage ?? new URL(endpoint, window.location.origin);
            if (nextPage === null) {
                url.searchParams.set('search', this.search);
                this.next = null;
                this.workers = [];
            }
            this.loading = true;
            this.failed = false;

            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error();

                const page = await response.json();
                if (request === this.requestNumber) {
                    this.workers = this.workers.concat(page.data);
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
