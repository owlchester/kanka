export const pasteItemLimit = 100;

export function parseInventoryList(text) {
    const items = [];
    const quantity = '([+-]?\\d+(?:[.,]\\d+)?)';
    const prefix = new RegExp(`^${quantity}(?:[x×]\\s*|\\s+[x×]\\s+|\\s+)(.+)$`, 'iu');
    const suffix = new RegExp(`^(.+?)\\s+[x×]\\s*${quantity}$`, 'iu');
    const parentheses = new RegExp(`^(.+?)\\s+\\(${quantity}\\)$`, 'u');
    const lines = text.split(/\r\n?|\n/u);

    for (const [index, raw] of lines.entries()) {
        const line = raw.trim().replace(/^(?:[-*+•]|\d+[.)])(?:\s+|$)/u, '').replace(/^\[[ xX]\](?:\s+|$)/u, '');
        if (!line) continue;
        if (items.length >= pasteItemLimit) return { error: 'too_many', line: index + 1 };

        const startsWithQuantity = line.match(prefix);
        const endsWithQuantity = line.match(suffix) ?? line.match(parentheses);
        const name = (startsWithQuantity?.[2] ?? endsWithQuantity?.[1] ?? line).trim();
        const amount = Number(startsWithQuantity?.[1] ?? endsWithQuantity?.[2] ?? 1);
        if (!Number.isInteger(amount) || amount < 0 || amount > 1_000_000_000) {
            return { error: 'invalid_quantity', line: index + 1 };
        }
        if ([...name].length > 191) return { error: 'long_name', line: index + 1 };

        items.push({ name, amount });
    }

    return { items };
}
