/** Returns whether the element has a name of its own, as a plugin or the site may give it. */
export declare function isNamed($node: JQuery): boolean;
/**
 * Gives the editing area the name of the element it stands in for. The labels
 * are copied as text, so that they need no id and a site can still replace the
 * name with an `aria-label`, which `aria-labelledby` would win over.
 */
export declare function nameEditable($editable: JQuery, $note: JQuery, defaultName: string): void;
