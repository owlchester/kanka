const tsCache = {};
const tsPending = {};

const DEFAULT_I18N = {
    load_more: "Load more",
    loading_more: "Loading more...",
    refine_hint: "Refine your search",
    showing_of: "Showing :shown of :total",
};

/**
 * Return localized dropdown pagination labels with English fallbacks.
 */
export const getDropdownI18n = () => {
    const custom =
        typeof window !== "undefined" && window.kankaDropdownI18n
            ? window.kankaDropdownI18n
            : {};

    return { ...DEFAULT_I18N, ...custom };
};

/**
 * Replace :shown and :total placeholders in the showing label template.
 */
export const formatShowingLabel = (template, shown, total) =>
    String(template || DEFAULT_I18N.showing_of)
        .replace(":shown", String(shown))
        .replace(":total", String(total));

/**
 * Build a search URL with encoded query and page parameters.
 */
export const buildPaginatedUrl = (url, query, page = 1) => {
    const separator = url.includes("?") ? "&" : "?";

    return `${url}${separator}q=${encodeURIComponent(query)}&page=${page}`;
};

/**
 * Normalize either a paginated { results, pagination } response or a legacy flat array.
 */
export const normalizePaginatedResponse = (data, page = 1) => {
    if (Array.isArray(data)) {
        return {
            results: data,
            pagination: {
                page,
                per_page: data.length,
                total: data.length,
                more: false,
            },
        };
    }

    const results = Array.isArray(data?.results) ? data.results : [];
    const pagination = data?.pagination || {};
    const total =
        typeof pagination.total === "number"
            ? pagination.total
            : results.length;
    const perPage =
        typeof pagination.per_page === "number"
            ? pagination.per_page
            : results.length;

    return {
        results,
        pagination: {
            page:
                typeof pagination.page === "number" ? pagination.page : page,
            per_page: perPage,
            total,
            more: Boolean(pagination.more),
        },
    };
};

/**
 * Fetch a paginated dropdown search response with in-memory caching and request deduplication.
 */
export const fetchPaginated = (url, query, page = 1) => {
    const key = buildPaginatedUrl(url, query, page);

    if (tsCache[key] !== undefined) {
        return Promise.resolve(tsCache[key]);
    }
    if (tsPending[key]) {
        return tsPending[key];
    }

    const promise = fetch(key, {
        headers: { "X-Requested-With": "XMLHttpRequest" },
    })
        .then((r) => {
            if (!r.ok) {
                if (
                    r.status === 503 &&
                    typeof window !== "undefined" &&
                    typeof window.showToast === "function"
                ) {
                    r.json().then((data) =>
                        window.showToast(data.message, "error"),
                    );
                }

                return [];
            }

            return r.json();
        })
        .then((data) => {
            const normalized = normalizePaginatedResponse(data, page);
            tsCache[key] = normalized;
            delete tsPending[key];

            return normalized;
        })
        .catch(() => {
            delete tsPending[key];

            return normalizePaginatedResponse([], page);
        });

    tsPending[key] = promise;

    return promise;
};

/**
 * Create a TomSelect remote pagination controller for a given endpoint URL.
 */
export const createRemotePagination = (
    url,
    { minQueryLength = 0, fetcher = fetchPaginated } = {},
) => {
    const statesByQuery = new Map();
    let activeQuery = "";
    let tsInstance = null;
    let footerEl = null;

    const getState = (query = activeQuery) => statesByQuery.get(query) || null;

    const updateFooter = () => {
        if (!footerEl) {
            return;
        }

        const state = getState();
        if (!state || (!state.more && !state.loading)) {
            footerEl.classList.add("hidden");
            footerEl.replaceChildren();

            return;
        }

        const i18n = getDropdownI18n();
        const visibleCount = tsInstance?.currentResults?.items?.length ?? 0;
        const shown = Math.min(
            state.total,
            Math.max(state.loaded, visibleCount),
        );

        const metaEl = document.createElement("span");
        metaEl.className = "ts-dropdown-footer-meta";
        const showingText = formatShowingLabel(
            i18n.showing_of,
            shown,
            state.total,
        );
        metaEl.textContent = state.more
            ? `${showingText} · ${i18n.refine_hint}`
            : showingText;

        footerEl.replaceChildren(metaEl);

        if (state.loading) {
            const loadingEl = document.createElement("span");
            loadingEl.className = "ts-dropdown-footer-loading";

            const iconEl = document.createElement("i");
            iconEl.className = "fa-solid fa-spinner fa-spin";
            iconEl.setAttribute("aria-hidden", "true");

            const textEl = document.createElement("span");
            textEl.textContent = i18n.loading_more;

            loadingEl.append(iconEl, textEl);
            footerEl.append(loadingEl);
        } else if (state.more) {
            const btnEl = document.createElement("button");
            btnEl.type = "button";
            btnEl.className = "ts-dropdown-footer-btn";
            btnEl.dataset.action = "load-more";
            btnEl.textContent = i18n.load_more;
            footerEl.append(btnEl);
        }

        footerEl.classList.remove("hidden");
    };

    const loadNextPage = async () => {
        const query = activeQuery;
        const state = getState(query);
        if (!state || !state.more || state.loading || !tsInstance) {
            return;
        }

        state.loading = true;
        updateFooter();

        const nextPage = state.page + 1;
        const res = await fetcher(url, query, nextPage);

        const scrollTop = tsInstance.dropdown_content?.scrollTop ?? 0;
        if (res.results.length > 0) {
            tsInstance.addOptions(res.results);
            tsInstance.refreshOptions(false);
            if (tsInstance.dropdown_content) {
                tsInstance.dropdown_content.scrollTop = scrollTop;
            }
        }

        state.page = res.pagination.page;
        state.loaded = state.loaded + res.results.length;
        state.total = res.pagination.total;
        state.more = res.pagination.more;
        state.loading = false;

        updateFooter();
    };

    const score = () => () => 1;

    const load = (query, callback) => {
        const trimmed = String(query ?? "").trim();
        if (trimmed.length < minQueryLength) {
            activeQuery = trimmed;
            updateFooter();
            callback();

            return;
        }

        activeQuery = trimmed;

        fetcher(url, trimmed, 1)
            .then((res) => {
                statesByQuery.set(trimmed, {
                    page: res.pagination.page,
                    loaded: res.results.length,
                    total: res.pagination.total,
                    more: res.pagination.more,
                    loading: false,
                });

                if (trimmed !== activeQuery) {
                    callback();

                    return;
                }

                if (tsInstance) {
                    tsInstance.clearOptions((_opt, value) =>
                        tsInstance.items.includes(value),
                    );
                }

                callback(res.results);
                updateFooter();
            })
            .catch(() => {
                callback();
                updateFooter();
            });
    };

    const attach = (ts) => {
        tsInstance = ts;
        if (!ts?.dropdown) {
            return;
        }

        footerEl = document.createElement("div");
        footerEl.className = "ts-dropdown-footer hidden";
        footerEl.addEventListener("mousedown", (e) => {
            e.preventDefault();
        });
        footerEl.addEventListener("click", (e) => {
            if (e.target.closest('[data-action="load-more"]')) {
                e.preventDefault();
                loadNextPage();
            }
        });

        ts.dropdown.appendChild(footerEl);

        if (ts.dropdown_content) {
            ts.dropdown_content.addEventListener("scroll", () => {
                const el = ts.dropdown_content;
                if (el.scrollTop + el.clientHeight >= el.scrollHeight - 24) {
                    loadNextPage();
                }
            });
        }

        ts.on("type", (value) => {
            activeQuery = String(value ?? "").trim();
            updateFooter();
        });

        ts.on("dropdown_open", () => {
            activeQuery = String(ts.lastValue ?? "").trim();
            updateFooter();
        });

        ts.on("load", () => {
            updateFooter();
        });
    };

    return {
        maxOptions: null,
        score,
        load,
        attach,
        loadNextPage,
        getState,
    };
};
