/**
 * @class core.key
 *
 * Object for keycodes.
 *
 * @singleton
 * @alternateClassName key
 */
declare const _default: {
    /**
     * @method isEdit
     *
     * @param {Number} keyCode
     * @return {Boolean}
     */
    isEdit: (keyCode: number | undefined) => boolean;
    /**
     * @method isRemove
     *
     * @param {Number} keyCode
     * @return {Boolean}
     */
    isRemove: (keyCode: number | undefined) => boolean;
    /**
     * @method isMove
     *
     * @param {Number} keyCode
     * @return {Boolean}
     */
    isMove: (keyCode: number | undefined) => boolean;
    /**
     * @method isNavigation
     *
     * @param {Number} keyCode
     * @return {Boolean}
     */
    isNavigation: (keyCode: number | undefined) => boolean;
    /**
     * @property {Object} nameFromCode
     * @property {String} nameFromCode.8 "BACKSPACE"
     */
    nameFromCode: Partial<Record<number, "B" | "U" | "S" | "I" | "BACKSPACE" | "TAB" | "ENTER" | "ESCAPE" | "SPACE" | "DELETE" | "LEFT" | "UP" | "RIGHT" | "DOWN" | "NUM0" | "NUM1" | "NUM2" | "NUM3" | "NUM4" | "NUM5" | "NUM6" | "NUM7" | "NUM8" | "E" | "J" | "K" | "L" | "R" | "V" | "Y" | "Z" | "SLASH" | "LEFTBRACKET" | "BACKSLASH" | "RIGHTBRACKET" | "HOME" | "END" | "PAGEUP" | "PAGEDOWN">>;
    code: {
        BACKSPACE: number;
        TAB: number;
        ENTER: number;
        ESCAPE: number;
        SPACE: number;
        DELETE: number;
        LEFT: number;
        UP: number;
        RIGHT: number;
        DOWN: number;
        NUM0: number;
        NUM1: number;
        NUM2: number;
        NUM3: number;
        NUM4: number;
        NUM5: number;
        NUM6: number;
        NUM7: number;
        NUM8: number;
        B: number;
        E: number;
        I: number;
        J: number;
        K: number;
        L: number;
        R: number;
        S: number;
        U: number;
        V: number;
        Y: number;
        Z: number;
        SLASH: number;
        LEFTBRACKET: number;
        BACKSLASH: number;
        RIGHTBRACKET: number;
        HOME: number;
        END: number;
        PAGEUP: number;
        PAGEDOWN: number;
    };
};
export default _default;
