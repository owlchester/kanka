// Match a specific type or tag before falling back to the free-form name.
const icons = [
    [/\b(potions?|elixirs?|antidotes?|vials?|flasks?|poisons?)\b/i, 'bubbling-potion', 'bg-success text-success-content'],
    [/\b(arrows?|bolts?|quivers?|ammunition|ammo)\b/i, 'arrow-cluster', 'bg-warning text-warning-content'],
    [/\b((cross|long|short)?bows?)\b/i, 'crossbow', 'bg-warning text-warning-content'],
    [/\b(daggers?|knives|knife)\b/i, 'knife', 'bg-primary/10 text-primary'],
    [/\b((long|short|great|broad)?swords?|blades?|rapiers?)\b/i, 'sword', 'bg-primary/10 text-primary'],
    [/\b((battle)?axes?|hatchets?)\b/i, 'axe', 'bg-primary/10 text-primary'],
    [/\b((war)?hammers?|maces?)\b/i, 'hammer', 'bg-primary/10 text-primary'],
    [/\b(shields?|bucklers?)\b/i, 'round-shield', 'bg-primary/10 text-primary'],
    [/\b(helms?|helmets?)\b/i, 'helmet', 'bg-primary/10 text-primary'],
    [/\b(armou?r|plate|mail|breastplates?)\b/i, 'vest', 'bg-primary/10 text-primary'],
    [/\b(keys?)\b/i, 'key', 'bg-warning text-warning-content'],
    [/\b(scrolls?|parchments?|letters?|maps?)\b/i, 'scroll-unfurled', 'bg-warning text-warning-content'],
    [/\b((spell)?books?|tomes?|journals?)\b/i, 'book', 'bg-warning text-warning-content'],
    [/\b(wands?|staff|staves|rods?)\b/i, 'crystal-wand', 'bg-info text-info-content'],
    [/\b(gems?|rub(y|ies)|diamonds?|crystals?|rings?|amulets?|jewell?ery)\b/i, 'gem', 'bg-info text-info-content'],
    [/\b(coins?|gold|silver|currency|gp|sp|cp)\b/i, 'gold-bar', 'bg-warning text-warning-content'],
    [/\b(rations?|food|bread|meat|apples?)\b/i, 'apple', 'bg-success text-success-content'],
    [/\b(torches|torch|lanterns?)\b/i, 'torch', 'bg-warning text-warning-content'],
];

export function inventoryIcon(item) {
    const hints = [item.item?.type ?? item.type, ...(item.item?.tags ?? []).map(tag => tag.name), item.display_name || item.name];
    for (const hint of hints) {
        if (!hint) continue;
        const match = icons.find(([pattern]) => pattern.test(hint));
        if (match) return `ra ra-${match[1]} ${match[2]}`;
    }
    return 'fa-regular fa-treasure-chest bg-base-200 text-neutral-content';
}
