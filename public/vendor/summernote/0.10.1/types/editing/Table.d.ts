import type { WrappedRange } from '../core/range';
import type { Settings } from '../types';
/**
 *
 * @class editing.Table
 *
 * Table
 *
 */
export default class Table {
    /**
     * handle tab key
     *
     * @param {WrappedRange} rng
     * @param {Boolean} isShift
     */
    tab(rng: WrappedRange, isShift?: boolean): void;
    /**
     * Add a new row
     *
     * @param {WrappedRange} rng
     * @param {String} position (top/bottom)
     * @return {Node}
     */
    addRow(rng: WrappedRange, position?: string): void;
    /**
     * Add a new col
     *
     * @param {WrappedRange} rng
     * @param {String} position (left/right)
     * @return {Node}
     */
    addCol(rng: WrappedRange, position?: string): void;
    /**
     * Delete current row
     *
     * @param {WrappedRange} rng
     * @return {Node}
     */
    deleteRow(rng: WrappedRange): void;
    /**
     * Delete current col
     *
     * @param {WrappedRange} rng
     * @return {Node}
     */
    deleteCol(rng: WrappedRange): void;
    /**
     * create empty table element
     *
     * @param {Number} rowCount
     * @param {Number} colCount
     * @return {Node}
     */
    createTable(colCount: number, rowCount: number, options?: Partial<Pick<Settings, 'tableClassName'>>): HTMLElement;
    /**
     * Delete current table
     *
     * @param {WrappedRange} rng
     * @return {Node}
     */
    deleteTable(rng: WrappedRange): void;
    /** Whether an element has no text and no other content. */
    isBlank(element: HTMLElement): boolean;
    /** Create a range at the end of a cell, before a <br> that holds its last line open. */
    createRangeAtEnd(cell: HTMLTableCellElement): WrappedRange;
    /**
     * List the cells of the rectangle from one node to another, extended to whole
     * merged cells. They belong to the innermost table that has a cell around
     * each of the two nodes.
     */
    findCells(from: Node, to: Node): HTMLTableCellElement[];
    /** Whether the given cells are all of those in the rectangle around them. */
    isRectangle(cells: HTMLTableCellElement[]): boolean;
    /**
     * Whether a cell touches an outer edge of its table.
     *
     * @param isEnd - the last row, else the first one
     */
    isInEdgeRow(cell: HTMLTableCellElement, isEnd: boolean): boolean;
    /** Create a table of the given cells, which form a rectangle. */
    copyCells(cells: HTMLTableCellElement[]): HTMLTableElement;
    /** Whether the given cells can become one: no cell goes from a thead to a tbody. */
    canMerge(cells: HTMLTableCellElement[]): boolean;
    /**
     * Merge cells that form a rectangle.
     *
     * @return the merged cell
     */
    mergeCells(cells: HTMLTableCellElement[]): HTMLTableCellElement;
    /** The positions that a cell can be split into. */
    private getSplitArea;
    /** Whether a cell covers several rows or columns. */
    canSplit(cell: HTMLTableCellElement): boolean;
    /** Split a merged cell. Its content stays in the first one of the new cells. */
    splitCell(cell: HTMLTableCellElement): void;
}
