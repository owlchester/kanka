declare function validFontName(fontName: string): string;
/**
 * @class core.env
 *
 * Object which check platform and agent
 *
 * @singleton
 * @alternateClassName env
 */
declare const _default: {
    isMac: boolean;
    isMSIE: boolean;
    isEdge: boolean;
    isFF: boolean;
    isPhantom: boolean;
    isWebkit: boolean;
    isChrome: boolean;
    isSafari: boolean;
    browserVersion: number | undefined;
    isSupportTouch: boolean;
    isFontInstalled: (fontName: string) => boolean;
    isW3CRangeSupport: boolean;
    inputEventName: string;
    genericFontFamilies: string[];
    validFontName: typeof validFontName;
};
export default _default;
