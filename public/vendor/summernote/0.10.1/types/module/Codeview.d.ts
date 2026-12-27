import type Context from '../Context';
import type { Settings } from '../types';
/** What is used of an editor of CodeMirror 5. */
export interface CodeMirrorEditor {
    getDoc(): {
        setValue(content: string): void;
    };
    getValue(): string;
    getInputField?(): HTMLElement;
    save(): void;
    setSize(width: number | string | null, height: number | string | null | undefined): void;
    toTextArea(): void;
    on(type: string, handler: (editor: CodeMirrorEditor, ...args: unknown[]) => void): void;
    ternServer?: TernServer;
}
interface TernServer {
    updateArgHints(editor: CodeMirrorEditor): void;
}
/** What is used of `CodeMirror` itself. The TernServer is one of its addons. */
interface CodeMirrorStatic {
    fromTextArea(textarea: HTMLTextAreaElement, options?: Record<string, unknown>): CodeMirrorEditor;
    TernServer: new (options: unknown) => TernServer;
}
/**
 * @class Codeview
 */
export default class CodeView {
    context: Context;
    $editor: JQuery;
    $editable: JQuery;
    $codable: JQuery;
    options: Settings;
    CodeMirrorConstructor: CodeMirrorStatic | undefined;
    constructor(context: Context);
    sync(html?: string): void;
    initialize(): void;
    /**
     * @return {Boolean}
     */
    isActivated(): boolean;
    /**
     * toggle codeview
     */
    toggle(): void;
    /**
     * purify input value
     * @param value
     * @returns {*}
     */
    purify(value: string): string;
    /**
     * activate code view
     */
    activate(): void;
    /**
     * deactivate code view
     */
    deactivate(): void;
    destroy(): void;
}
export {};
