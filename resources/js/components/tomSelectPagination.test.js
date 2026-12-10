import { describe, it } from "node:test";
import assert from "node:assert/strict";
import {
    buildPaginatedUrl,
    createRemotePagination,
    formatShowingLabel,
    normalizePaginatedResponse,
} from "./tomSelectPagination.js";

describe("tomSelectPagination helpers", () => {
    it("builds paginated URLs cleanly with or without existing query parameters", () => {
        assert.equal(
            buildPaginatedUrl("/search/live", "Elf", 1),
            "/search/live?q=Elf&page=1",
        );
        assert.equal(
            buildPaginatedUrl("/search/type/1?with-family=1", "High Elf", 2),
            "/search/type/1?with-family=1&q=High%20Elf&page=2",
        );
    });

    it("normalizes both paginated payloads and legacy flat arrays", () => {
        const legacy = normalizePaginatedResponse([{ id: 1, text: "Elf" }], 1);
        assert.deepEqual(legacy, {
            results: [{ id: 1, text: "Elf" }],
            pagination: { page: 1, per_page: 1, total: 1, more: false },
        });

        const paginated = normalizePaginatedResponse(
            {
                results: [{ id: 1, text: "Elf 1" }],
                pagination: { page: 1, per_page: 15, total: 30, more: true },
            },
            1,
        );
        assert.deepEqual(paginated, {
            results: [{ id: 1, text: "Elf 1" }],
            pagination: { page: 1, per_page: 15, total: 30, more: true },
        });
    });

    it("formats showing label placeholders", () => {
        assert.equal(
            formatShowingLabel("Showing :shown of :total", 15, 30),
            "Showing 15 of 30",
        );
    });
});

describe("createRemotePagination", () => {
    it("loads page 1 and appends page 2 options without resetting", async () => {
        const calls = [];
        const fetcher = async (_url, query, page) => {
            calls.push({ query, page });
            if (page === 1) {
                return {
                    results: [{ id: 1, text: "Elf 1" }],
                    pagination: { page: 1, per_page: 1, total: 2, more: true },
                };
            }

            return {
                results: [{ id: 2, text: "Elf 2" }],
                pagination: { page: 2, per_page: 1, total: 2, more: false },
            };
        };

        const added = [];
        let refreshCalls = 0;
        const listeners = {};
        const fakeTs = {
            lastValue: "Elf",
            currentResults: { items: [] },
            dropdown: null,
            dropdown_content: { scrollTop: 42 },
            addOptions: (opts) => added.push(...opts),
            refreshOptions: () => {
                refreshCalls += 1;
            },
            on: (event, cb) => {
                listeners[event] = cb;
            },
        };

        const controller = createRemotePagination("/search", { fetcher });
        controller.attach(fakeTs);

        await new Promise((resolve) => {
            controller.load("Elf", () => resolve());
        });

        assert.deepEqual(controller.getState("Elf"), {
            page: 1,
            loaded: 1,
            total: 2,
            more: true,
            loading: false,
        });

        await controller.loadNextPage();

        assert.deepEqual(calls, [
            { query: "Elf", page: 1 },
            { query: "Elf", page: 2 },
        ]);
        assert.deepEqual(added, [{ id: 2, text: "Elf 2" }]);
        assert.equal(refreshCalls, 1);
        assert.deepEqual(controller.getState("Elf"), {
            page: 2,
            loaded: 2,
            total: 2,
            more: false,
            loading: false,
        });

        // Calling loadNextPage when more is false should no-op
        await controller.loadNextPage();
        assert.equal(calls.length, 2);
    });

    it("enforces minQueryLength when configured", () => {
        let fetched = false;
        let callbackCalledWithEmpty = false;

        const controller = createRemotePagination("/search", {
            minQueryLength: 2,
            fetcher: async () => {
                fetched = true;
                return { results: [], pagination: { page: 1, per_page: 15, total: 0, more: false } };
            },
        });

        controller.load("E", (res) => {
            callbackCalledWithEmpty = res === undefined;
        });

        assert.equal(fetched, false);
        assert.equal(callbackCalledWithEmpty, true);
    });
});
