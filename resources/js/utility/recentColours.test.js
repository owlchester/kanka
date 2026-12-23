import { describe, it } from "node:test";
import assert from "node:assert/strict";
import {
    buildSwatches,
    DEFAULT_RECENT_COLOURS_KEY,
    loadRecentColours,
    MAX_RECENT_COLOURS,
    saveRecentColour,
    SUGGESTED_COLOURS,
    TARGET_SWATCH_COUNT,
} from "./recentColours.js";

function createMemoryStorage(initial = {}) {
    const map = new Map(Object.entries(initial));

    return {
        getItem: (key) => (map.has(key) ? map.get(key) : null),
        setItem: (key, value) => map.set(key, String(value)),
    };
}

describe("recentColours", () => {
    it("isolates remembered colours by storage key", () => {
        const storage = createMemoryStorage();

        const mapRecents = saveRecentColour("#112233", [], DEFAULT_RECENT_COLOURS_KEY, storage);
        const relationRecents = saveRecentColour("#445566", [], "recent_colors:relations", storage);

        assert.deepEqual(mapRecents, ["#112233"]);
        assert.deepEqual(relationRecents, ["#445566"]);
        assert.deepEqual(loadRecentColours(DEFAULT_RECENT_COLOURS_KEY, storage), ["#112233"]);
        assert.deepEqual(loadRecentColours("recent_colors:relations", storage), ["#445566"]);
    });

    it("deduplicates case-insensitively, promotes the latest colour, and caps at MAX_RECENT_COLOURS", () => {
        const storage = createMemoryStorage();
        let recents = [];

        for (let i = 0; i < MAX_RECENT_COLOURS + 2; i++) {
            const hex = `#0000${String(i).padStart(2, "0")}`;
            recents = saveRecentColour(hex, recents, "recent_colors:relations", storage);
        }

        assert.equal(recents.length, MAX_RECENT_COLOURS);
        assert.equal(recents[0], "#000011");

        recents = saveRecentColour("#000005", recents, "recent_colors:relations", storage);
        assert.equal(recents.length, MAX_RECENT_COLOURS);
        assert.equal(recents[0], "#000005");
        assert.equal(recents.filter((c) => c === "#000005").length, 1);
    });

    it("ignores empty values when saving so clearing a colour does not pollute recents", () => {
        const storage = createMemoryStorage();
        const existing = ["#abcdef"];

        assert.deepEqual(saveRecentColour("", existing, "recent_colors:relations", storage), existing);
        assert.deepEqual(saveRecentColour(null, existing, "recent_colors:relations", storage), existing);
        assert.equal(storage.getItem("recent_colors:relations"), null);
    });

    it("handles malformed JSON in storage gracefully", () => {
        const storage = createMemoryStorage({ "recent_colors:relations": "{broken" });

        assert.deepEqual(loadRecentColours("recent_colors:relations", storage), []);
    });

    it("fills swatches with suggested colours up to TARGET_SWATCH_COUNT and includes an unsaved initial colour", () => {
        const swatches = buildSwatches(["#123456"], { initialColour: "#654321" });

        assert.equal(swatches.length, TARGET_SWATCH_COUNT);
        assert.equal(swatches[0], "#123456");
        assert.equal(swatches[1], "#654321");
        assert.equal(swatches[2], SUGGESTED_COLOURS[0]);
    });
});
