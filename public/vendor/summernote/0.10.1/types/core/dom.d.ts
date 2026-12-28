import type { NonEmptyArray } from './lists';
import type { EventHandler } from '../types';
/** A position in the document: before the child, or the character, at `offset` of `node`. */
export interface BoundaryPoint {
    node: Node;
    offset: number;
}
export type NodePredicate = (node: Node) => unknown;
/**
 * An element with a certain node name. Type guards use this instead of only
 * the element: `HTMLElement` is the same type as `HTMLSpanElement`, so "not a
 * <span>" would leave nothing of it.
 */
export type NamedElement<Name extends string, E extends HTMLElement = HTMLElement> = E & {
    readonly nodeName: Name;
};
/** The type of the element that a tag name creates. */
export type TagElement<Name extends string> = Lowercase<Name> extends keyof HTMLElementTagNameMap ? HTMLElementTagNameMap[Lowercase<Name>] : HTMLElement;
export type HeadingElement = NamedElement<`H${1 | 2 | 3 | 4 | 5 | 6 | 7}`>;
export type PurePara = NamedElement<`DIV${string}` | `P${string}`> | HeadingElement;
export type Para = PurePara | NamedElement<'LI', HTMLLIElement>;
export type List = NamedElement<'UL', HTMLUListElement> | NamedElement<'OL', HTMLOListElement>;
export type Cell = NamedElement<'TD' | 'TH', HTMLTableCellElement>;
export interface SplitOptions {
    isSkipPaddingBlankHTML?: boolean;
    isNotSplitEdgePoint?: boolean;
    isDiscardEmptySplits?: boolean;
}
type MaybeNode = Node | null | undefined;
/**
 * @method isEditable
 *
 * returns whether node is `note-editable` or not.
 */
declare function isEditable(node: MaybeNode): boolean | null | undefined;
/**
 * @method isControlSizing
 *
 * returns whether node is `note-control-sizing` or not.
 */
declare function isControlSizing(node: MaybeNode): boolean | null | undefined;
/**
 * @method makePredByNodeName
 *
 * returns predicate which judge whether nodeName is same
 */
declare function makePredByNodeName<Name extends string>(nodeName: Name): (node: MaybeNode) => node is NamedElement<Uppercase<Name>, TagElement<Name>>;
/**
 * @method isText
 *
 *
 *
 * @return true if node's type is text(3)
 */
declare function isText(node: MaybeNode): node is Text;
/**
 * @method isElement
 *
 *
 *
 * @return true if node's type is element(1)
 */
declare function isElement(node: MaybeNode): node is Element;
/**
 * ex) br, col, embed, hr, img, input, ...
 * @see http://www.w3.org/html/wg/drafts/html/master/syntax.html#void-elements
 */
declare function isVoid(node: MaybeNode): boolean | null | undefined;
declare function isPara(node: MaybeNode): node is Para;
declare function isHeading(node: MaybeNode): node is HeadingElement;
declare function isPurePara(node: MaybeNode): node is PurePara;
declare function isInline(node: MaybeNode): boolean;
declare function isList(node: MaybeNode): node is List;
declare function isCell(node: MaybeNode): node is Cell;
declare function isBodyContainer(node: MaybeNode): boolean | null | undefined;
declare function isParaInline(node: MaybeNode): boolean;
declare function isBodyInline(node: MaybeNode): boolean;
/**
 * returns whether nodeB is closest sibling of nodeA
 */
declare function isClosestSibling(nodeA: Node, nodeB: MaybeNode): boolean;
/**
 * returns array of closest siblings with node
 *
 * @param [pred] - predicate function
 */
declare function withClosestSiblings(node: Node, pred?: NodePredicate): NonEmptyArray<Node>;
/**
 * @method nodeLength
 *
 * returns #text's text size or element's childNodes size
 */
declare function nodeLength(node: MaybeNode): number;
/**
 * returns whether deepest child node is empty or not.
 */
declare function deepestChildIsEmpty(node: Element): boolean;
/**
 * returns whether node is empty or not.
 */
declare function isEmpty(node: MaybeNode): boolean;
/**
 * find nearest ancestor predicate hit
 *
 * @param pred - predicate function
 */
declare function ancestor<T extends Node>(node: MaybeNode, pred: (node: Node) => node is T): T | null;
declare function ancestor(node: MaybeNode, pred: NodePredicate): Node | null;
/**
 * find nearest ancestor only single child blood line and predicate hit
 *
 * @param pred - predicate function
 */
declare function singleChildAncestor<T extends Node>(node: Node, pred: (node: Node) => node is T): T | null;
declare function singleChildAncestor(node: Node, pred: NodePredicate): Node | null;
/**
 * returns new array of ancestor nodes (until predicate hit).
 *
 * @param [pred] - predicate function
 */
declare function listAncestor(node: MaybeNode, pred?: NodePredicate): Node[];
/**
 * find farthest ancestor predicate hit
 */
declare function lastAncestor<T extends Node>(node: MaybeNode, pred: (node: Node) => node is T): T | undefined;
declare function lastAncestor(node: MaybeNode, pred: NodePredicate): Node | undefined;
/**
 * returns common ancestor node between two nodes.
 */
declare function commonAncestor(nodeA: MaybeNode, nodeB: MaybeNode): Node | null;
/**
 * listing all previous siblings (until predicate hit).
 *
 * @param [pred] - predicate function
 */
declare function listPrev(node: MaybeNode, pred?: NodePredicate): Node[];
/**
 * listing next siblings (until predicate hit).
 *
 * @param [pred] - predicate function
 */
declare function listNext(node: MaybeNode, pred?: NodePredicate): Node[];
/**
 * listing descendant nodes
 *
 * @param [pred] - predicate function
 */
declare function listDescendant<T extends Node>(node: Node, pred: (node: Node) => node is T): T[];
declare function listDescendant(node: Node, pred?: NodePredicate): Node[];
/**
 * wrap node with new tag.
 *
 * @param wrapperName - tagName of wrapper
 * @return wrapper
 */
declare function wrap<Name extends string>(node: Node, wrapperName: Name): TagElement<Name>;
/**
 * insert node after preceding
 *
 * @param preceding - predicate function
 */
declare function insertAfter<T extends Node>(node: T, preceding: Node): T;
/**
 * append elements.
 */
declare function appendChildNodes<T extends Node>(node: T, aChild: ArrayLike<Node>, isSkipPaddingBlankHTML?: boolean): T;
/**
 * returns whether boundaryPoint is left edge or not.
 */
declare function isLeftEdgePoint(point: BoundaryPoint): boolean;
/**
 * returns whether boundaryPoint is right edge or not.
 */
declare function isRightEdgePoint(point: BoundaryPoint): boolean;
/**
 * returns whether boundaryPoint is edge or not.
 */
declare function isEdgePoint(point: BoundaryPoint): boolean;
/**
 * returns whether node is left edge of ancestor or not.
 */
declare function isLeftEdgeOf(node: MaybeNode, ancestor: MaybeNode): boolean;
/**
 * returns whether node is right edge of ancestor or not.
 */
declare function isRightEdgeOf(node: MaybeNode, ancestor: MaybeNode): boolean;
/**
 * returns whether point is left edge of ancestor or not.
 */
declare function isLeftEdgePointOf(point: BoundaryPoint, ancestor: MaybeNode): boolean;
/**
 * returns whether point is right edge of ancestor or not.
 */
declare function isRightEdgePointOf(point: BoundaryPoint, ancestor: MaybeNode): boolean;
/**
 * returns offset from parent.
 */
declare function position(node: Node): number;
declare function hasChildren(node: MaybeNode): boolean;
/**
 * returns previous boundaryPoint
 */
declare function prevPoint(point: BoundaryPoint, isSkipInnerOffset?: boolean): BoundaryPoint | null;
/**
 * returns next boundaryPoint
 */
declare function nextPoint(point: BoundaryPoint, isSkipInnerOffset?: boolean): BoundaryPoint | null;
/**
 * Find next boundaryPoint for preorder / depth first traversal of the DOM
 * returns next boundaryPoint with empty node
 */
declare function nextPointWithEmptyNode(point: BoundaryPoint, isSkipInnerOffset?: boolean): BoundaryPoint | {
    node: null;
    offset: number;
} | null;
/**
 * returns whether pointA and pointB is same or not.
 */
declare function isSamePoint(pointA: BoundaryPoint, pointB: BoundaryPoint): boolean;
/**
 * returns whether point is visible (can set cursor) or not.
 */
declare function isVisiblePoint(point: BoundaryPoint): boolean;
/**
 * @method prevPointUtil
 */
declare function prevPointUntil(point: BoundaryPoint | null, pred: (point: BoundaryPoint) => unknown): BoundaryPoint | null;
/**
 * @method nextPointUntil
 */
declare function nextPointUntil(point: BoundaryPoint | null, pred: (point: BoundaryPoint) => unknown): BoundaryPoint | null;
/**
 * returns whether point has character or not.
 */
declare function isCharPoint(point: BoundaryPoint): boolean | "";
/**
 * returns whether point has space or not.
 */
declare function isSpacePoint(point: BoundaryPoint): boolean;
/**
 * @method walkPoint - preorder / depth first traversal of the DOM
 */
declare function walkPoint(startPoint: BoundaryPoint, endPoint: BoundaryPoint, handler: (point: BoundaryPoint) => void, isSkipInnerOffset?: boolean): void;
/**
 * @method makeOffsetPath
 *
 * return offsetPath(array of offset) from ancestor
 *
 * @param ancestor - ancestor node
 */
declare function makeOffsetPath(ancestor: Node, node: Node): number[];
/**
 * @method fromOffsetPath
 *
 * return element from offsetPath(array of offset)
 *
 * @param ancestor - ancestor node
 * @param offsets - offsetPath
 */
declare function fromOffsetPath(ancestor: Node, offsets: number[]): Node;
/**
 * @method splitTree
 *
 * split tree by point
 *
 * @param root - split root
 * @param [options.isSkipPaddingBlankHTML] - default: false
 * @param [options.isNotSplitEdgePoint] - default: false
 * @return right node of boundaryPoint
 */
declare function splitTree(root: Node, point: BoundaryPoint, options?: SplitOptions): Node | null;
/**
 * split point
 */
declare function splitPoint(point: BoundaryPoint, isInline?: boolean): {
    rightNode: MaybeNode;
    container: Node;
};
declare function create<Name extends string>(nodeName: Name): TagElement<Name>;
declare function createText(text: string): Text;
/**
 * @method remove
 *
 * remove node, (isRemoveChild: remove child or not)
 */
declare function remove(node: MaybeNode, isRemoveChild?: boolean): void;
/**
 * @method removeWhile
 */
declare function removeWhile(node: MaybeNode, pred: NodePredicate): void;
/**
 * @method replace
 *
 * replace node with provided nodeName
 *
 * @return new node
 */
declare function replace<Name extends string>(node: HTMLElement, nodeName: Name): TagElement<Name>;
/**
 * @param [stripLinebreaks] - default: false
 */
declare function value($node: JQuery, stripLinebreaks?: boolean): string;
/**
 * @method html
 *
 * get the HTML contents of node
 */
declare function html($node: JQuery, isNewlineOnBlock?: boolean): string;
declare function posFromPlaceholder(placeholder: Element): {
    left: number;
    top: number;
};
declare function attachEvents($node: JQuery, events: Record<string, EventHandler>): void;
declare function detachEvents($node: JQuery, events: Record<string, EventHandler>): void;
/**
 * @method isCustomStyleTag
 *
 * assert if a node contains a "note-styletag" class,
 * which implies that's a custom-made style tag node
 *
 */
declare function isCustomStyleTag(node: MaybeNode): boolean | null | undefined;
declare const _default: {
    /** @property {String} NBSP_CHAR */
    NBSP_CHAR: string;
    /** @property {String} ZERO_WIDTH_NBSP_CHAR */
    ZERO_WIDTH_NBSP_CHAR: string;
    /** @property {String} blank */
    blank: string;
    /** @property {String} emptyPara */
    emptyPara: string;
    makePredByNodeName: typeof makePredByNodeName;
    isEditable: typeof isEditable;
    isControlSizing: typeof isControlSizing;
    isText: typeof isText;
    isElement: typeof isElement;
    isVoid: typeof isVoid;
    isPara: typeof isPara;
    isPurePara: typeof isPurePara;
    isHeading: typeof isHeading;
    isInline: typeof isInline;
    isBlock: (node: MaybeNode) => boolean;
    isBodyInline: typeof isBodyInline;
    isBody: (node: MaybeNode) => node is NamedElement<"BODY", HTMLBodyElement>;
    isParaInline: typeof isParaInline;
    isPre: (node: MaybeNode) => node is NamedElement<"PRE", HTMLPreElement>;
    isList: typeof isList;
    isTable: (node: MaybeNode) => node is NamedElement<"TABLE", HTMLTableElement>;
    isData: (node: MaybeNode) => node is NamedElement<"DATA", HTMLDataElement>;
    isCell: typeof isCell;
    isBlockquote: (node: MaybeNode) => node is NamedElement<"BLOCKQUOTE", HTMLQuoteElement>;
    isBodyContainer: typeof isBodyContainer;
    isAnchor: (node: MaybeNode) => node is NamedElement<"A", HTMLAnchorElement>;
    isDiv: (node: MaybeNode) => node is NamedElement<"DIV", HTMLDivElement>;
    isLi: (node: MaybeNode) => node is NamedElement<"LI", HTMLLIElement>;
    isBR: (node: MaybeNode) => node is NamedElement<"BR", HTMLBRElement>;
    isSpan: (node: MaybeNode) => node is NamedElement<"SPAN", HTMLSpanElement>;
    isB: (node: MaybeNode) => node is NamedElement<"B", HTMLElement>;
    isU: (node: MaybeNode) => node is NamedElement<"U", HTMLElement>;
    isS: (node: MaybeNode) => node is NamedElement<"S", HTMLElement>;
    isI: (node: MaybeNode) => node is NamedElement<"I", HTMLElement>;
    isImg: (node: MaybeNode) => node is NamedElement<"IMG", HTMLImageElement>;
    isTextarea: (node: MaybeNode) => node is NamedElement<"TEXTAREA", HTMLTextAreaElement>;
    deepestChildIsEmpty: typeof deepestChildIsEmpty;
    isEmpty: typeof isEmpty;
    isEmptyAnchor: (item: MaybeNode) => boolean;
    isClosestSibling: typeof isClosestSibling;
    withClosestSiblings: typeof withClosestSiblings;
    nodeLength: typeof nodeLength;
    isLeftEdgePoint: typeof isLeftEdgePoint;
    isRightEdgePoint: typeof isRightEdgePoint;
    isEdgePoint: typeof isEdgePoint;
    isLeftEdgeOf: typeof isLeftEdgeOf;
    isRightEdgeOf: typeof isRightEdgeOf;
    isLeftEdgePointOf: typeof isLeftEdgePointOf;
    isRightEdgePointOf: typeof isRightEdgePointOf;
    prevPoint: typeof prevPoint;
    nextPoint: typeof nextPoint;
    nextPointWithEmptyNode: typeof nextPointWithEmptyNode;
    isSamePoint: typeof isSamePoint;
    isVisiblePoint: typeof isVisiblePoint;
    prevPointUntil: typeof prevPointUntil;
    nextPointUntil: typeof nextPointUntil;
    isCharPoint: typeof isCharPoint;
    isSpacePoint: typeof isSpacePoint;
    walkPoint: typeof walkPoint;
    ancestor: typeof ancestor;
    singleChildAncestor: typeof singleChildAncestor;
    listAncestor: typeof listAncestor;
    lastAncestor: typeof lastAncestor;
    listNext: typeof listNext;
    listPrev: typeof listPrev;
    listDescendant: typeof listDescendant;
    commonAncestor: typeof commonAncestor;
    wrap: typeof wrap;
    insertAfter: typeof insertAfter;
    appendChildNodes: typeof appendChildNodes;
    position: typeof position;
    hasChildren: typeof hasChildren;
    makeOffsetPath: typeof makeOffsetPath;
    fromOffsetPath: typeof fromOffsetPath;
    splitTree: typeof splitTree;
    splitPoint: typeof splitPoint;
    create: typeof create;
    createText: typeof createText;
    remove: typeof remove;
    removeWhile: typeof removeWhile;
    replace: typeof replace;
    html: typeof html;
    value: typeof value;
    posFromPlaceholder: typeof posFromPlaceholder;
    attachEvents: typeof attachEvents;
    detachEvents: typeof detachEvents;
    isCustomStyleTag: typeof isCustomStyleTag;
};
export default _default;
