/** The box of a rect in the document. */
export interface Bounds {
    top: number;
    left: number;
    width: number;
    height: number;
}
/**
 * @class core.func
 *
 * func utils (for high-order func's arg)
 *
 * @singleton
 * @alternateClassName func
 */
declare function eq(itemA: unknown): (itemB: unknown) => boolean;
declare function eq2(itemA: unknown, itemB: unknown): boolean;
declare function peq2<K extends PropertyKey>(propName: K): <T extends Record<K, unknown>>(itemA: T, itemB: T) => boolean;
declare function ok(): boolean;
declare function fail(): boolean;
declare function not<A extends unknown[]>(f: (...args: A) => unknown): (...args: A) => boolean;
declare function and<T, A, B>(fA: (item: T) => A, fB: (item: T) => B): (item: T) => B;
declare function self<T>(a: T): T;
declare function invoke<K extends PropertyKey, A extends unknown[], R>(obj: Record<K, (...args: A) => R>, method: K): (...args: A) => R;
/**
 * reset globally-unique id
 *
 */
declare function resetUniqueId(): void;
/**
 * generate a globally-unique id
 *
 * @param [prefix]
 */
declare function uniqueId(prefix?: string | number): string;
/**
 * returns bnd (bounds) from rect
 *
 * - IE Compatibility Issue: http://goo.gl/sRLOAo
 * - Scroll Issue: http://goo.gl/sNjUc
 *
 * @param rect
 * @return bounds
 */
declare function rect2bnd(rect?: Pick<DOMRect, 'top' | 'left' | 'right' | 'bottom'> | null): Bounds;
/**
 * returns a copy of the object where the keys have become the values and the values the keys.
 * @param obj
 */
declare function invertObject<K extends string, V extends PropertyKey>(obj: Record<K, V>): Partial<Record<V, K>>;
/**
 * @param namespace
 * @param [prefix]
 */
declare function namespaceToCamel<P extends string = ''>(namespace: string, prefix?: P): `${P}${string}`;
/**
 * Returns a function, that, as long as it continues to be invoked, will not
 * be triggered. The function will be called after it stops being called for
 * N milliseconds. If `immediate` is passed, trigger the function on the
 * leading edge, instead of the trailing.
 * @param func
 * @param wait
 * @param [immediate]
 */
declare function debounce<T, A extends unknown[]>(func: (this: T, ...args: A) => void, wait: number, immediate?: boolean): (this: T, ...args: A) => void;
declare function isValidUrl(url: string): boolean;
declare const _default: {
    eq: typeof eq;
    eq2: typeof eq2;
    peq2: typeof peq2;
    ok: typeof ok;
    fail: typeof fail;
    self: typeof self;
    not: typeof not;
    and: typeof and;
    invoke: typeof invoke;
    resetUniqueId: typeof resetUniqueId;
    uniqueId: typeof uniqueId;
    rect2bnd: typeof rect2bnd;
    invertObject: typeof invertObject;
    namespaceToCamel: typeof namespaceToCamel;
    debounce: typeof debounce;
    isValidUrl: typeof isValidUrl;
};
export default _default;
