import type { WrappedRange } from '../core/range';
/** The formats that a text has or has not. */
export type ToggleName = 'bold' | 'italic' | 'underline' | 'strikethrough' | 'superscript' | 'subscript';
export type Align = 'left' | 'center' | 'right' | 'justify';
/** Whether all of the text in the range has the format. */
export declare function isOn(rng: WrappedRange, name: ToggleName): boolean;
/**
 * Turn the format on, or off if all of the text has it.
 *
 * @return the range to select, or `null` if there is nothing to format in it
 */
export declare function toggle(rng: WrappedRange, name: ToggleName, isWithCSS: boolean): WrappedRange | null;
/**
 * Set a style of the text, or remove it if the value is empty.
 *
 * @param isReusable - whether an element around all of the text takes the style
 * @return the range to select, or `null` if there is nothing to format in it
 */
export declare function setStyle(rng: WrappedRange, property: string, value: string, isReusable?: (el: Element) => boolean): WrappedRange | null;
export declare function setColor(rng: WrappedRange, name: 'foreColor' | 'backColor', color: string, isWithCSS: boolean): WrappedRange | null;
/**
 * What the browser holds for the text typed next at the caret, for example
 * after ctrl+B, as commands with their values.
 */
export declare function getPending(rng: WrappedRange): [command: ToggleName | 'foreColor' | 'backColor', value?: string][];
/** Remove the formatting tags and the styles of the text, also of the blocks that are in the range as a whole. */
export declare function removeFormat(rng: WrappedRange): WrappedRange | null;
/**
 * Put the text in links: one for each paragraph, as far as possible.
 *
 * @return the links, none if there is no text
 */
export declare function wrapWithLink(rng: WrappedRange): HTMLElement[];
/**
 * Change the blocks in the range to the given one, or put it around text that
 * is in no block or in a list item or a table cell.
 *
 * @return the range to select, or `null` if nothing changed
 */
export declare function formatBlock(rng: WrappedRange, tagName: string): WrappedRange | null;
/** @return the range to select */
export declare function justify(rng: WrappedRange, align: Align): WrappedRange;
/**
 * Merge the texts that a command has split, and keep the range on them. The
 * selection does not follow in WebKit, but a range of the document does.
 */
export declare function mergeTexts(rng: WrappedRange, root: Node): WrappedRange;
/** @return the range around what was in the link */
export declare function unlink(anchor: HTMLAnchorElement): WrappedRange;
/**
 * Look at blocks that the browser is about to join. Chromium and WebKit give
 * the text that moves the look it had before, as inline styles.
 *
 * @param target - what the browser is going to delete
 * @return a function that takes these styles off again, `null` if no blocks are joined
 */
export declare function watchJoin(target: AbstractRange): (() => void) | null;
