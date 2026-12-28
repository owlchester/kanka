import type Context from '../Context';
import type { Bookmark } from '../core/range';
interface Snapshot {
    contents: string;
    bookmark: Bookmark;
}
/**
 * A record of the contents, kept as its difference from the record before it.
 * Only the side that is not in `History.contents` is stored: crossing the step
 * replaces `length` characters at `start` with `text`, and stores what was
 * there to come back.
 */
interface Step {
    start: number;
    length: number;
    text: string;
    bookmark: Bookmark;
}
export default class History {
    stack: Step[];
    stackOffset: number;
    context: Context;
    $editable: JQuery;
    editable: HTMLElement;
    /** The contents of the record at stackOffset. */
    contents: string;
    /** What the browser made of them, which differs if it normalizes them. */
    recorded: string;
    /** Whether the next record is under way: a command runs or text was typed. */
    isStepOpen: boolean;
    /** Tells whether `current` is still right. Gone once the editor is destroyed. */
    observer: MutationObserver | null;
    /** The current contents, or null after a change. */
    current: string | null;
    constructor(context: Context);
    destroy(): void;
    /**
     * The current contents. A long document takes a while to serialize, so it is
     * done again only after a change.
     */
    html(): string;
    makeBookmark(): Bookmark;
    makeSnapshot(): Snapshot;
    applySnapshot(snapshot: Snapshot): void;
    /**
     * Move `contents` to the record before or after the current one.
     */
    private cross;
    private apply;
    /**
    * @method rewind
    * Rewinds the history stack back to the first snapshot taken.
    * Leaves the stack intact, so that "Redo" can still be used.
    */
    rewind(): void;
    /**
    *  @method commit
    *  Resets history stack, but keeps current editor's content.
    */
    commit(): void;
    /**
    * @method reset
    * Resets the history stack completely; reverting to an empty editor.
    */
    reset(): void;
    /**
     * undo
     */
    undo(): void;
    /**
     * redo
     */
    redo(): void;
    /**
     * Create a snapshot if the contents are not yet recorded
     */
    recordChanges(): void;
    /**
     * Start a step, unless one is under way. What changed since the last record
     * was not done by the user, so it gets a record of its own. What changes by
     * other hands during the step cannot be told apart and belongs to it.
     */
    openStep(): void;
    /**
     * Record the result of a command. If it changed nothing, update the last
     * record instead of adding a step that undoes nothing.
     */
    recordCommand(): void;
    isRecorded(): boolean;
    /**
     * recorded undo
     */
    recordUndo(): void;
}
export {};
