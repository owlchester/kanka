/** An array with at least one item. */
export type NonEmptyArray<T> = [T, ...T[]];
type Falsy = null | undefined | false | 0 | 0n | '';
/**
 * returns the first item of an array.
 */
declare function head<T>(array: Readonly<NonEmptyArray<T>>): T;
declare function head<T>(array: ArrayLike<T>): T | undefined;
/**
 * returns the last item of an array.
 */
declare function last<T>(array: Readonly<NonEmptyArray<T>>): T;
declare function last<T>(array: ArrayLike<T>): T | undefined;
/**
 * returns everything but the last entry of the array.
 */
declare function initial<T>(array: readonly T[]): T[];
/**
 * returns the rest of the items in an array.
 */
declare function tail<T>(array: readonly T[]): T[];
/**
 * returns item of array
 */
declare function find<T, S extends T>(array: ArrayLike<T>, pred: (item: T) => item is S): S | undefined;
declare function find<T>(array: ArrayLike<T>, pred: (item: T) => unknown): T | undefined;
/**
 * returns true if all of the values in the array pass the predicate truth test.
 */
declare function all<T>(array: ArrayLike<T>, pred: (item: T) => unknown): boolean;
/**
 * returns true if the value is present in the list.
 */
declare function contains<T>(array: readonly T[] | DOMTokenList | null | undefined, item: T | null | undefined): boolean;
/**
 * get sum from a list
 *
 * @param array - array
 * @param [fn] - iterator
 */
declare function sum(array: readonly number[]): number;
declare function sum<T>(array: readonly T[], fn: (item: T) => number): number;
/**
 * returns a copy of the collection with array type.
 * @param collection - collection eg) node.childNodes, ...
 */
declare function from<T>(collection: ArrayLike<T>): T[];
/**
 * returns whether list is empty or not
 */
declare function isEmpty(array: ArrayLike<unknown> | null | undefined): boolean;
/**
 * cluster elements by predicate function.
 *
 * @param array - array
 * @param fn - predicate function for cluster rule
 */
declare function clusterBy<T>(array: readonly T[], fn: (itemA: T, itemB: T) => unknown): NonEmptyArray<T>[];
/**
 * returns a copy of the array with all false values removed
 *
 * @param array - array
 */
declare function compact<T>(array: ArrayLike<T>): Exclude<T, Falsy>[];
/**
 * produces a duplicate-free version of the array
 */
declare function unique<T>(array: ArrayLike<T>): T[];
/**
 * returns next item.
 */
declare function next<T>(array: readonly T[] | null | undefined, item: T | null | undefined): T | null | undefined;
/**
 * returns prev item.
 */
declare function prev<T>(array: readonly T[] | null | undefined, item: T | null | undefined): T | null | undefined;
/**
 * @class core.list
 *
 * list utils
 *
 * @singleton
 * @alternateClassName list
 */
declare const _default: {
    head: typeof head;
    last: typeof last;
    initial: typeof initial;
    tail: typeof tail;
    prev: typeof prev;
    next: typeof next;
    find: typeof find;
    contains: typeof contains;
    all: typeof all;
    sum: typeof sum;
    from: typeof from;
    isEmpty: typeof isEmpty;
    clusterBy: typeof clusterBy;
    compact: typeof compact;
    unique: typeof unique;
};
export default _default;
