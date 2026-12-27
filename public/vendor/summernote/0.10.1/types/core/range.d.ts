import type { BoundaryPoint, NodePredicate } from './dom';
/** The start and the end of a range. */
export interface BoundaryPoints {
    sc: Node;
    so: number;
    ec: Node;
    eo: number;
}
/** A range as offsets from an ancestor, which outlives changes of the nodes. */
export interface Bookmark {
    s: {
        path: number[];
        offset: number;
    };
    e: {
        path: number[];
        offset: number;
    };
}
/**
   * Wrapped Range
   *
   * @constructor
   * @param {Node} sc - start container
   * @param {Number} so - start offset
   * @param {Node} ec - end container
   * @param {Number} eo - end offset
   */
declare class WrappedRange {
    sc: Node;
    so: number;
    ec: Node;
    eo: number;
    isOnEditable: () => boolean;
    isOnList: () => boolean;
    isOnAnchor: () => boolean;
    isOnCell: () => boolean;
    isOnData: () => boolean;
    constructor(sc: Node, so: number, ec: Node, eo: number);
    nativeRange(): Range;
    getPoints(): BoundaryPoints;
    getStartPoint(): BoundaryPoint;
    getEndPoint(): BoundaryPoint;
    /**
     * select update visible range
     */
    select(): this;
    /**
     * Scrolls the container down if the start of the range is below its visible part
     *
     * @return {WrappedRange}
     */
    scrollIntoView(container: HTMLElement): this;
    /**
     * @return {WrappedRange}
     */
    normalize(): WrappedRange;
    /**
     * returns matched nodes on range
     *
     * @param {Function} [pred] - predicate function
     * @param {Object} [options]
     * @param {Boolean} [options.includeAncestor]
     * @param {Boolean} [options.fullyContains]
     * @return {Node[]}
     */
    nodes(pred?: NodePredicate | null, options?: {
        includeAncestor?: boolean;
        fullyContains?: boolean;
    }): Node[];
    /**
     * returns commonAncestor of range
     * @return {Element} - commonAncestor
     */
    commonAncestor(): Node | null;
    /**
     * returns expanded range by pred
     *
     * @param {Function} pred - predicate function
     * @return {WrappedRange}
     */
    expand(pred: NodePredicate): WrappedRange;
    /**
     * @param {Boolean} isCollapseToStart
     * @return {WrappedRange}
     */
    collapse(isCollapseToStart?: boolean): WrappedRange;
    /**
     * splitText on range
     */
    splitText(): WrappedRange;
    /**
     * delete contents on range
     * @return {WrappedRange}
     */
    deleteContents(): WrappedRange;
    /**
     * makeIsOn: return isOn(pred) function
     */
    makeIsOn(pred: NodePredicate): () => boolean;
    /**
     * @param {Function} pred
     * @return {Boolean}
     */
    isLeftEdgeOf(pred: NodePredicate): boolean | null;
    /**
     * returns whether range was collapsed or not
     */
    isCollapsed(): boolean;
    /**
     * wrap inline nodes which children of body with paragraph
     *
     * @return {WrappedRange}
     */
    wrapBodyInlineWithPara(): WrappedRange;
    /**
     * insert node at current cursor
     *
     * @param {Node} node
     * @param {Boolean} doNotInsertPara - default is false, removes added <p> that's added if true
     * @return {Node}
     */
    insertNode<T extends Node>(node: T, doNotInsertPara?: boolean): T;
    /**
     * Replace the contents of this range with the node and keep the caret where
     * it is. Every browser moves a Range along when text nodes are split or
     * merged, but WebKit does not move the selection.
     *
     * @param {Node} node - a text is merged with the ones next to it
     */
    replaceWithNode(node: Node): void;
    /**
     * insert html at current cursor
     */
    pasteHTML(markup: string): Node[];
    /**
     * insert the child nodes of the container at current cursor
     *
     * @param {Node} container
     * @return {Node[]}
     */
    insertContents(container: Node): Node[];
    /**
     * returns text in range
     *
     * @return {String}
     */
    toString(): string;
    /**
     * returns range for word before cursor
     *
     * @param {Boolean} [findAfter] - find after cursor, default: false
     * @return {WrappedRange}
     */
    getWordRange(findAfter?: boolean): WrappedRange;
    /**
     * returns range for words before cursor
     *
     * @param {Boolean} [findAfter] - find after cursor, default: false
     * @return {WrappedRange}
     */
    getWordsRange(findAfter?: boolean): WrappedRange;
    /**
     * returns range for words before cursor that match with a Regex
     *
     * example:
     *  range: 'hi @Peter Pan'
     *  regex: '/@[a-z ]+/i'
     *  return range: '@Peter Pan'
     *
     * @param {RegExp} [regex]
     * @return {WrappedRange|null}
     */
    getWordsMatchRange(regex: RegExp): WrappedRange | null;
    /**
     * create offsetPath bookmark
     *
     * @param {Node} editable
     */
    bookmark(editable: Node): Bookmark;
    /**
     * create offsetPath bookmark base on paragraph
     *
     * @param {Node[]} paras
     */
    paraBookmark(paras: Node[]): Bookmark;
    /**
     * getClientRects
     * @return {Rect[]}
     */
    getClientRects(): DOMRectList;
}
export type { WrappedRange };
interface CreateRange {
    (sc: Node, so: number, ec: Node, eo: number): WrappedRange;
    /** Collapsed at the point. */
    (sc: Node, so: number): WrappedRange;
    /** The selection, or a point in the element if there is none. */
    (bodyElement: Element): WrappedRange;
    /** The selection, if there is one. */
    (): WrappedRange | null;
}
/**
 * Data structure
 *  * BoundaryPoint: a point of dom tree
 *  * BoundaryPoints: two boundaryPoints corresponding to the start and the end of the Range
 *
 * See to http://www.w3.org/TR/DOM-Level-2-Traversal-Range/ranges.html#Level-2-Range-Position
 */
declare const _default: {
    /**
     * create Range Object From arguments or Browser Selection
     *
     * @param {Node} sc - start container
     * @param {Number} so - start offset
     * @param {Node} ec - end container
     * @param {Number} eo - end offset
     * @return {WrappedRange}
     */
    create: CreateRange;
    createFromBodyElement: (bodyElement: Node, isCollapseToStart?: boolean) => WrappedRange;
    createFromSelection: () => WrappedRange | null;
    /**
     * @method
     *
     * create WrappedRange from node
     *
     * @param {Node} node
     * @return {WrappedRange}
     */
    createFromNode: (node: Node) => WrappedRange;
    /**
     * create WrappedRange from node after position
     *
     * @param {Node} node
     * @return {WrappedRange}
     */
    createFromNodeBefore: (node: Node) => WrappedRange;
    /**
     * create WrappedRange from node after position
     *
     * @param {Node} node
     * @return {WrappedRange}
     */
    createFromNodeAfter: (node: Node) => WrappedRange;
    /**
     * @method
     *
     * create WrappedRange from bookmark
     *
     * @param {Node} editable
     * @param {Object} bookmark
     * @return {WrappedRange}
     */
    createFromBookmark: (editable: Node, bookmark: Bookmark) => WrappedRange;
    /**
     * @method
     *
     * create WrappedRange from paraBookmark
     *
     * @param {Object} bookmark
     * @param {Node[]} paras
     * @return {WrappedRange}
     */
    createFromParaBookmark: (bookmark: Bookmark, paras: Node[]) => WrappedRange;
};
export default _default;
