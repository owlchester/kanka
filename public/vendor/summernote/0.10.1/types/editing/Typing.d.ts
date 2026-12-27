import Bullet from '../editing/Bullet';
import type Context from '../Context';
import type { WrappedRange } from '../core/range';
import type { Settings } from '../types';
/**
 * @class editing.Typing
 *
 * Typing
 *
 */
export default class Typing {
    bullet: Bullet;
    options: Settings;
    constructor(context: Context);
    /**
     * insert tab
     *
     * @param {WrappedRange} rng
     * @param {Number} tabsize
     */
    insertTab(rng: WrappedRange, tabsize: number): void;
    /**
     * insert paragraph
     *
     * @param {jQuery} $editable
     * @param {WrappedRange} rng Can be used in unit tests to "mock" the range
     *
     * blockquoteBreakingLevel
     *   0 - No break, the new paragraph remains inside the quote
     *   1 - Break the first blockquote in the ancestors list
     *   2 - Break all blockquotes, so that the new paragraph is not quoted (this is the default)
     */
    insertParagraph(editable: HTMLElement, rng?: WrappedRange | null): void;
}
