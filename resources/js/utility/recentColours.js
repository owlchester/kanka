export const DEFAULT_RECENT_COLOURS_KEY = "recent_colors";
export const MAX_RECENT_COLOURS = 10;
export const TARGET_SWATCH_COUNT = 9;
export const SUGGESTED_COLOURS = [
    "#93c5fd",
    "#f87171",
    "#fb923c",
    "#facc15",
    "#4ade80",
    "#2dd4bf",
    "#a78bfa",
    "#f472b6",
    "#94a3b8",
];

function resolveStorage(storage) {
    if (storage) {
        return storage;
    }

    return typeof localStorage !== "undefined" ? localStorage : null;
}

export function loadRecentColours(storageKey = DEFAULT_RECENT_COLOURS_KEY, storage = null) {
    const store = resolveStorage(storage);
    if (!store) {
        return [];
    }

    try {
        const raw = store.getItem(storageKey);
        const parsed = raw ? JSON.parse(raw) : [];

        return Array.isArray(parsed)
            ? parsed.filter((colour) => typeof colour === "string" && colour.trim() !== "")
            : [];
    } catch {
        return [];
    }
}

export function saveRecentColour(
    hex,
    recents = [],
    storageKey = DEFAULT_RECENT_COLOURS_KEY,
    storage = null,
) {
    const value = typeof hex === "string" ? hex.trim() : "";
    if (!value) {
        return [...recents];
    }

    const updated = [
        value,
        ...recents.filter((colour) => colour.toLowerCase() !== value.toLowerCase()),
    ].slice(0, MAX_RECENT_COLOURS);

    const store = resolveStorage(storage);
    if (store) {
        try {
            store.setItem(storageKey, JSON.stringify(updated));
        } catch {
            // Ignore storage quota / privacy mode failures.
        }
    }

    return updated;
}

export function buildSwatches(
    recents = [],
    {
        initialColour = null,
        suggested = SUGGESTED_COLOURS,
        targetCount = TARGET_SWATCH_COUNT,
    } = {},
) {
    const seen = new Set();
    const result = [];

    const append = (colour) => {
        if (typeof colour !== "string" || colour.trim() === "") {
            return;
        }
        const normalized = colour.toLowerCase();
        if (seen.has(normalized)) {
            return;
        }
        seen.add(normalized);
        result.push(colour);
    };

    for (const colour of recents) {
        append(colour);
    }

    if (initialColour) {
        append(initialColour);
    }

    for (const colour of suggested) {
        if (result.length >= targetCount) {
            break;
        }
        append(colour);
    }

    return result;
}
