function toCamelCase(name) {
    return name.replace(/-([a-z])/g, (_, char) => char.toUpperCase());
}

function getPropDefinitions(component) {
    const props = component?.props;
    if (!props) {
        return null;
    }

    if (Array.isArray(props)) {
        return Object.fromEntries(props.map((name) => [name, null]));
    }

    return typeof props === 'object' ? props : null;
}

function isBooleanProp(propDef) {
    if (!propDef) {
        return false;
    }

    if (propDef === Boolean || propDef.type === Boolean) {
        return true;
    }

    return Array.isArray(propDef.type) && propDef.type.includes(Boolean);
}

export function parseBoundValue(raw) {
    const trimmed = String(raw).trim();

    if (trimmed === 'true') return true;
    if (trimmed === 'false') return false;
    if (trimmed === 'null') return null;
    if (trimmed === 'undefined') return undefined;
    if (/^-?\d+(\.\d+)?$/.test(trimmed)) return Number(trimmed);
    if (trimmed.startsWith("'") && trimmed.endsWith("'") && trimmed.length >= 2) {
        return trimmed.slice(1, -1);
    }

    try {
        return JSON.parse(trimmed);
    } catch {
        return trimmed;
    }
}

export function extractElementProps(el, component = null) {
    if (!el) {
        return {};
    }

    const propDefs = getPropDefinitions(component);
    const result = {};

    for (const attr of Array.from(el.attributes)) {
        const isBound = attr.name.startsWith(':');
        const rawName = isBound ? attr.name.slice(1) : attr.name;

        if (rawName === 'class' || rawName === 'id' || rawName === 'style') {
            continue;
        }

        const camelName = toCamelCase(rawName);
        const propName = propDefs && Object.prototype.hasOwnProperty.call(propDefs, rawName)
            ? rawName
            : camelName;

        if (rawName.startsWith('data-') && (!propDefs || !Object.prototype.hasOwnProperty.call(propDefs, propName))) {
            continue;
        }

        let value = isBound ? parseBoundValue(attr.value) : attr.value;

        if (propDefs && isBooleanProp(propDefs[propName])) {
            if (value === 0 || value === '0' || value === 'false' || value === '') {
                value = false;
            } else if (value === 1 || value === '1' || value === 'true') {
                value = true;
            }
        }

        result[propName] = value;
    }

    return result;
}
