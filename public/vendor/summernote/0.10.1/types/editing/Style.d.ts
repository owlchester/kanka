import type { WrappedRange } from '../core/range';
/**
 * The style of a node, and with `Style.current()` also that of the selection:
 * the optional properties come only from there.
 */
export interface StyleInfo {
    'font-family': string;
    /** With up to three decimals. `NaN` if the font size does not start with a number. */
    'font-size': number;
    /** The match of the unit in the font size, such as `['px']`. */
    'font-size-unit': RegExpMatchArray | null;
    'text-align': string;
    'list-style-type': string;
    'line-height': string;
    'font-bold'?: 'bold' | 'normal';
    'font-italic'?: 'italic' | 'normal';
    'font-underline'?: 'underline' | 'normal';
    'font-subscript'?: 'subscript' | 'normal';
    'font-superscript'?: 'superscript' | 'normal';
    'font-strikethrough'?: 'strikethrough' | 'normal';
    'list-style'?: 'none' | 'ordered' | 'unordered';
    /** The link around the start of the selection, `false` or `null` if there is none. */
    anchor?: HTMLAnchorElement | false | null;
    /** From the start of the selection up to the editable, which is left out. */
    ancestors?: Node[];
    range?: WrappedRange;
}
export interface StyleNodesOptions {
    nodeName?: string;
    expandClosestSibling?: boolean;
    onlyPartialContains?: boolean;
}
export default class Style {
    /**
     * @method jQueryCSS
     *
     * [workaround] for old jQuery
     * passing an array of style properties to .css()
     * will result in an object of property-value pairs.
     * (compability with version < 1.9)
     *
     * @private
     * @param  {jQuery} $obj
     * @param  {Array} propertyNames - An array of one or more CSS properties.
     * @return {Object}
     */
    jQueryCSS<Name extends string>($obj: JQuery, propertyNames: Name[]): Record<Name, string>;
    /**
     * returns style object from node
     *
     * @param {jQuery} $node
     * @return {Object}
     */
    fromNode($node: JQuery): StyleInfo;
    /**
     * paragraph level style
     *
     * @param {WrappedRange} rng
     * @param {Object} styleInfo
     */
    stylePara(rng: WrappedRange, styleInfo: JQuery.PlainObject<string | number>): void;
    /**
     * insert and returns styleNodes on range.
     *
     * @param {WrappedRange} rng
     * @param {Object} [options] - options for styleNodes
     * @param {String} [options.nodeName] - default: `SPAN`
     * @param {Boolean} [options.expandClosestSibling] - default: `false`
     * @param {Boolean} [options.onlyPartialContains] - default: `false`
     * @return {Node[]}
     */
    styleNodes(rng: WrappedRange, options?: StyleNodesOptions): HTMLElement[];
    /**
     * get current style on cursor
     *
     * @param {WrappedRange} rng
     * @return {Object} - object contains style properties.
     */
    current(rng: WrappedRange): StyleInfo;
}
