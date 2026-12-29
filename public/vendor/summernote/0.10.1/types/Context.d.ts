import type { LayoutInfo, Memo, Module, ModuleConstructor, Settings, UI } from './types';
/** One editor. Modules and plugins get it as their first argument. */
export default class Context {
    $note: JQuery;
    memos: Record<string, Memo>;
    modules: Record<string, Module>;
    layoutInfo: LayoutInfo;
    options: Settings;
    ui: UI;
    /**
     * @param {jQuery} $note
     * @param {Object} options
     */
    constructor($note: JQuery, options: Settings);
    /**
     * create layout and initialize modules and other resources
     */
    initialize(): this;
    /**
     * destroy modules and other resources and remove layout
     */
    destroy(): void;
    /**
     * clear the contents, destroy modules and other resources and initialize them again
     */
    reset(): void;
    _initialize(): void;
    _destroy(): void;
    code(html?: undefined): string;
    code(html: string): void;
    isDisabled(): boolean;
    enable(): void;
    disable(): void;
    triggerEvent(namespace: string, ...args: unknown[]): void;
    initializeModule(key: string): void;
    module(key: string): Module | undefined;
    module(key: string, ModuleClass: ModuleConstructor, withoutIntialize?: boolean): void;
    removeModule(key: string): void;
    memo(key: string): Memo;
    memo(key: string, obj: Memo): void;
    removeMemo(key: string): void;
    /**
     * Some buttons need to change their visual style immediately once they get pressed
     */
    createInvokeHandlerAndUpdateState(namespace: string, value?: unknown): (event: JQuery.TriggeredEvent) => void;
    createInvokeHandler(namespace: string, value?: unknown): (event: JQuery.TriggeredEvent) => void;
    /**
     * Calls `module.method`. A name without a dot is a method of the context, or
     * else of the editor. Returns `undefined` if there is no such method.
     */
    invoke(namespace: string, ...args: unknown[]): any;
}
