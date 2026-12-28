/**
 * Parse a freeform numeric+unit string such as "50 gp", "2.5 lb", "$12.50", "1,200 cr", "3kg", or "10".
 *
 * @param {string|number|null|undefined} raw
 * @returns {{ value: number, unit: string, prefix: boolean } | null}
 */
export function parseMetric(raw) {
    if (raw === null || raw === undefined) {
        return null;
    }

    const str = String(raw).trim();
    if (!str) {
        return null;
    }

    const match = str.match(/^([$€£¥])?\s*(-?\d[\d.,]*)\s*([a-zA-Z%°µ]+(?:\s+[a-zA-Z%°µ]+)*)?$/);
    if (!match || (match[1] && match[3])) return null;

    // Keep the existing "1,200" thousands convention, but recognise decimal commas
    // and grouped amounts in either notation. Reject malformed groupings.
    let number = match[2];
    if (/^-?[1-9]\d{0,2}(,\d{3})+(\.\d+)?$/.test(number)) {
        number = number.replaceAll(',', '');
    } else if (/^-?\d{1,3}(\.\d{3})+,\d+$/.test(number)) {
        number = number.replaceAll('.', '').replace(',', '.');
    } else if (/^-?\d+([.,]\d+)?$/.test(number)) {
        number = number.replace(',', '.');
    } else {
        return null;
    }

    const value = Number(number);
    if (!Number.isFinite(value)) return null;
    return {
        value,
        unit: match[1] || (match[3] || '').toLowerCase(),
        prefix: Boolean(match[1]),
    };
}

/**
 * Format a numeric value cleanly (up to 2 decimal places without trailing zeros).
 *
 * @param {number} value
 * @returns {string}
 */
export function formatMetricNumber(value) {
    const rounded = Math.round(value * 100) / 100;
    return rounded.toLocaleString(undefined, {
        maximumFractionDigits: 2,
    });
}

/**
 * Aggregate a freeform metric field (e.g. 'effective_price', 'effective_weight') across inventory items,
 * multiplying each item's parsed value by its quantity (`amount`).
 *
 * @param {Array<Record<string, any>>} items
 * @param {string} field
 * @returns {{ totals: Array<{ amount: number, unit: string, prefix: boolean, formatted: string }>, formatted: string, unparsedCount: number }}
 */
export function aggregateMetrics(items, field) {
    const buckets = new Map();
    let unparsedCount = 0;

    for (const item of items) {
        const raw = item?.[field];
        if (raw === null || raw === undefined || String(raw).trim() === '') {
            continue;
        }

        const parsed = parseMetric(raw);
        if (!parsed) {
            unparsedCount++;
            continue;
        }

        const qty = Math.max(0, Number(item.amount ?? 1));
        const key = `${parsed.prefix ? 'P:' : 'S:'}${parsed.unit}`;
        const existing = buckets.get(key) || {
            amount: 0,
            unit: parsed.unit,
            prefix: parsed.prefix,
        };
        existing.amount += parsed.value * qty;
        buckets.set(key, existing);
    }

    const totals = Array.from(buckets.values()).map((entry) => {
        const numStr = formatMetricNumber(entry.amount);
        let formatted = numStr;
        if (entry.unit) {
            formatted = entry.prefix ? `${entry.unit}${numStr}` : `${numStr} ${entry.unit}`;
        }
        return {
            ...entry,
            formatted,
        };
    });

    return {
        totals,
        formatted: totals.map((t) => t.formatted).join(', '),
        unparsedCount,
    };
}

/**
 * Extract numeric value for sorting; returns null when unparseable.
 *
 * @param {string|number|null|undefined} raw
 * @returns {number|null}
 */
export function numericMetricValue(raw) {
    const parsed = parseMetric(raw);
    return parsed ? parsed.value : null;
}

/**
 * Parse charges string such as "3/5" or "4".
 *
 * @param {string|null|undefined} raw
 * @returns {{ current: number, max: number|null } | null}
 */
export function parseCharges(raw) {
    if (raw === null || raw === undefined) {
        return null;
    }
    const str = String(raw).trim();
    if (!str) {
        return null;
    }

    const slashMatch = str.match(/^(\d+)\s*\/\s*(\d+)$/);
    if (slashMatch) {
        return {
            current: Number(slashMatch[1]),
            max: Number(slashMatch[2]),
        };
    }

    const singleMatch = str.match(/^(\d+)$/);
    if (singleMatch) {
        return {
            current: Number(singleMatch[1]),
            max: null,
        };
    }

    return null;
}

/**
 * Step charges by delta (+1 or -1), clamping between 0 and max (if present).
 *
 * @param {string|null|undefined} raw
 * @param {number} delta
 * @returns {string|null}
 */
export function stepCharges(raw, delta) {
    const parsed = parseCharges(raw);
    if (!parsed) {
        return null;
    }

    let next = Math.max(0, parsed.current + delta);
    if (parsed.max !== null) {
        next = Math.min(parsed.max, next);
        return `${next}/${parsed.max}`;
    }

    return String(next);
}
