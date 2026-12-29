import type { WrappedRange } from '../core/range';
export default class Bullet {
    /**
     * toggle ordered list
     */
    insertOrderedList(editable: HTMLElement): void;
    /**
     * toggle unordered list
     */
    insertUnorderedList(editable: HTMLElement): void;
    /**
     * Indent. An item without one before it has nothing to be nested into. It
     * stays, and so do the ones selected with it in the same list, as their
     * levels would no longer match.
     */
    indent(editable: HTMLElement): void;
    /**
     * outdent
     */
    outdent(editable: HTMLElement): void;
    /**
     * toggle list
     *
     * @param {String} listName - OL or UL
     */
    toggleList(listName: string, editable?: HTMLElement): void;
    /**
     * Turn the paragraphs into items, in a list for each run of them.
     */
    wrapList(paras: HTMLElement[], listName: string): void;
    /**
     * Move the item to the end of the previous one, which has to exist.
     */
    indentItem(item: HTMLElement): void;
    /**
     * Move the item one level up, or out of the list if it is on the first. What
     * follows the item stays behind it and, if possible, on its level.
     *
     * @param {HTMLElement} item
     * @param {HTMLElement[]} [run] - the nested items from it on that move at once
     * @return {HTMLElement} the item, or the paragraph that it became
     */
    outdentItem(item: HTMLElement, run?: HTMLElement[]): HTMLElement;
    /**
     * Take the contents out of an item: its text as paragraphs, and its blocks.
     */
    unwrapItem(item: HTMLElement): Node[];
    /**
     * Leave an empty item, or an empty paragraph at the end of an item, as Enter
     * does.
     *
     * @param {Node} para - item or paragraph
     * @return {HTMLElement|null} where the caret goes, null if there is no such item
     */
    leaveItem(para: Node): HTMLElement | null;
    /**
     * Whether the caret is at the start of an item
     */
    isAtItemStart(rng: WrappedRange): boolean;
    /**
     * How to join the item at the caret with the line before it in the list, as
     * Backspace does. Firefox loses the caret or does nothing, and the others
     * leave an empty item with the sublist.
     *
     * @return {Function|null} null if it is left to the browser
     */
    getJoin(rng: WrappedRange): (() => void) | null;
}
