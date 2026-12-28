import History from '../editing/History';
import Style from '../editing/Style';
import * as format from '../editing/Format';
import Typing from '../editing/Typing';
import Table from '../editing/Table';
import Bullet from '../editing/Bullet';
import type Context from '../Context';
import type { WrappedRange } from '../core/range';
import type { LangInfo, Settings } from '../types';
/** A command that runs between `beforeCommand` and `afterCommand`. */
type Command<Args extends unknown[] = []> = (this: Editor, ...args: Args) => void;
/** What `createLink` takes. */
export interface LinkOptions {
    url: string;
    text: string;
    isNewWindow?: boolean;
    /** What to replace with the link, by default the last range. */
    range?: WrappedRange | null;
}
/** What `getLinkInfo` returns. */
export interface LinkInfo {
    range: WrappedRange;
    text: string;
    url: string | undefined;
    /** Missing if there is no link yet. */
    isNewWindow?: boolean;
}
type FormatCommand = format.ToggleName | `justify${'Left' | 'Center' | 'Right' | 'Full'}` | 'removeFormat' | 'foreColor' | 'backColor' | 'formatBlock' | 'unlink';
/**
 * @class Editor
 */
export default class Editor {
    context: Context;
    $note: JQuery;
    $editor: JQuery;
    $editable: JQuery;
    options: Settings;
    lang: LangInfo;
    editable: HTMLElement;
    lastRange: WrappedRange | null;
    snapshot: ReturnType<History['makeSnapshot']> | null;
    hasKeyShortCut?: boolean;
    filler?: Node | null;
    /** Removes the styles that the browser adds to text it moves to another block. */
    cleanJoin?: (() => void) | null;
    /** Whether an input event comes from a command that triggers change itself. */
    isChangeTriggered?: boolean;
    style: Style;
    table: Table;
    typing: Typing;
    bullet: Bullet;
    history: History;
    bold: Command<[value?: string]>;
    italic: Command<[value?: string]>;
    underline: Command<[value?: string]>;
    strikethrough: Command<[value?: string]>;
    superscript: Command<[value?: string]>;
    subscript: Command<[value?: string]>;
    justifyLeft: Command<[value?: string]>;
    justifyCenter: Command<[value?: string]>;
    justifyRight: Command<[value?: string]>;
    justifyFull: Command<[value?: string]>;
    removeFormat: Command<[value?: string]>;
    backColor: Command<[value?: string]>;
    formatH1: Command;
    formatH2: Command;
    formatH3: Command;
    formatH4: Command;
    formatH5: Command;
    formatH6: Command;
    fontName: Command<[value: string]>;
    fontSize: Command<[value: string | number]>;
    fontSizeUnit: Command<[value: string]>;
    insertParagraph: Command;
    insertOrderedList: Command;
    insertUnorderedList: Command;
    indent: Command;
    outdent: Command;
    insertNode: Command<[node: Node]>;
    insertText: Command<[text: string]>;
    pasteText: (text: string) => void;
    pasteHTML: Command<[markup: string]>;
    insertContents: Command<[container: Node]>;
    pasteContents: Command<[container: Node]>;
    formatBlock: Command<[tagName: string, $target?: JQuery]>;
    insertHorizontalRule: Command;
    lineHeight: Command<[value: string | number]>;
    createLink: Command<[linkInfo: LinkOptions]>;
    color: Command<[colorInfo: {
        foreColor?: string;
        backColor?: string;
    }]>;
    foreColor: Command<[colorCode: string]>;
    insertTable: Command<[dimension: string]>;
    removeMedia: Command;
    floatMe: Command<[value: string]>;
    resize: Command<[value: string | number]>;
    constructor(context: Context);
    initialize(): void;
    destroy(): void;
    handleKeyMap(event: JQuery.TriggeredEvent): boolean;
    preventDefaultEditableShortCuts(event: JQuery.TriggeredEvent): void;
    isLimited(pad?: number, event?: JQuery.TriggeredEvent): boolean;
    checkLinkUrl(linkUrl: string): string;
    /**
     * create range
     * @return {WrappedRange}
     */
    createRange(): WrappedRange;
    /**
     * create a new range from the list of elements
     *
     * @param {list} dom element list
     * @return {WrappedRange}
     */
    createRangeFromList(lst: Node[]): WrappedRange;
    /**
     * set the last range
     *
     * if given rng is exist, set rng as the last range
     * or create a new range at the end of the document
     *
     * @param {WrappedRange} rng
     */
    setLastRange(rng?: WrappedRange | null): void;
    getLastRange(ignored?: JQuery): WrappedRange;
    /**
     * saveRange
     *
     * save current range
     *
     * @param {Boolean} [thenCollapse=false]
     */
    saveRange(thenCollapse?: boolean): void;
    /**
     * restoreRange
     *
     * restore lately range
     */
    restoreRange(): void;
    saveTarget(node: HTMLElement): void;
    clearTarget(): void;
    restoreTarget(): HTMLElement | undefined;
    /**
     * currentStyle
     *
     * current style
     * @return {Object|Boolean} unfocus
     */
    currentStyle(): import("../editing/Style").StyleInfo;
    /**
     * style from node
     *
     * @param {jQuery} $node
     * @return {Object}
     */
    styleFromNode($node: JQuery): import("../editing/Style").StyleInfo;
    /**
     * undo
     */
    undo(): void;
    commit(): void;
    /**
     * redo
     */
    redo(): void;
    /**
     * Give what changed since the last record an undo step of its own, before and
     * after the contents are set without a command.
     */
    recordChanges(): void;
    /**
     * before command
     */
    beforeCommand(): void;
    /**
     * after command
     * @param {Boolean} isPreventTrigger
     */
    afterCommand(isPreventTrigger?: boolean): void;
    /**
     * The selected part of the filler that holds a new font until text is typed,
     * see fontStyling().
     */
    getFillerRange(): WrappedRange | null;
    /**
     * Select the filler, so that what comes next replaces it.
     */
    selectFiller(): void;
    /**
     * Put the caret behind the filler, as browsers hide it while text is selected.
     */
    collapseFiller(): void;
    /**
     * Remove the filler from the text that was put behind it without a key event,
     * for example by an emoji picker. The browser moves the caret along.
     */
    removeFiller(): void;
    /**
     * Handle Backspace at the start of a list item, unless the browser has to.
     */
    joinItem(event: JQuery.TriggeredEvent): boolean;
    /**
     * handle tab key
     */
    tab(): false | void;
    /**
     * handle shift+tab key
     */
    untab(): false | void;
    /**
     * run given function between beforeCommand and afterCommand
     */
    wrapCommand<Args extends unknown[]>(fn: (this: Editor, ...args: Args) => unknown): Command<Args>;
    /**
     * removed (function added by 1der1)
    */
    removed(rng?: WrappedRange, node?: HTMLElement, tagName?: string): void;
    /**
     * insert image
     *
     * @param {String} src
     * @param {String|Function} param
     * @return {Promise}
     */
    insertImage(src: string, param?: string | (($image: JQuery) => void)): JQuery.PromiseBase<void, never, never, never, never, never, never, never, never, never, never, never>;
    /**
     * insertImages
     * @param {File[]} files
     */
    insertImagesAsDataURL(files: FileList | File[]): void;
    /**
     * insertImagesOrCallback
     * @param {File[]} files
     */
    insertImagesOrCallback(files: FileList | File[]): void;
    /**
     * return selected plain text
     * @return {String} text
     */
    getSelectedText(): string;
    onFormatBlock(tagName: string, $target?: JQuery): void;
    formatPara(): void;
    /**
     * Run a command on the selection, like document.execCommand
     *
     * @param isChangeTriggered - whether the caller triggers change
     */
    applyFormat(command: FormatCommand, value?: string, isChangeTriggered?: boolean): void;
    /**
     * Tell the page about a command, as a browser does
     */
    triggerInput(command: FormatCommand, isChangeTriggered: boolean): void;
    /**
     * Insert the filler at the caret, in the format of the text to come
     */
    insertFiller(rng: WrappedRange): WrappedRange;
    fontStyling(target: string, value: string | number): void;
    /**
     * unlink
     *
     * @type command
     */
    unlink(): void;
    /**
     * returns link info
     *
     * @return {Object}
     * @return {WrappedRange} return.range
     * @return {String} return.text
     * @return {Boolean} [return.isNewWindow=true]
     * @return {String} [return.url=""]
     */
    getLinkInfo(): LinkInfo;
    addRow(position: 'top' | 'bottom'): void;
    addCol(position: 'left' | 'right'): void;
    deleteRow(): void;
    deleteCol(): void;
    deleteTable(): void;
    /** Merge the selected cells of a table. */
    mergeCells(): void;
    /** Split the merged cell at the caret, or those among the selected cells. */
    splitCell(): void;
    /**
     * @param {Position} pos
     * @param {jQuery} $target - target element
     * @param {Boolean} [bKeepRatio] - keep ratio
     */
    resizeTo(pos: {
        x: number;
        y: number;
    }, $target: JQuery, bKeepRatio?: boolean): void;
    /**
     * returns whether editable area has focus or not.
     */
    hasFocus(): boolean;
    /**
     * set focus
     */
    focus(): void;
    /**
     * returns whether contents is empty or not.
     * @return {Boolean}
     */
    isEmpty(): boolean;
    /**
     * Removes all contents and restores the editable instance to an _emptyPara_.
     */
    empty(): void;
    /**
     * normalize content
     */
    normalizeContent(): void;
}
export {};
