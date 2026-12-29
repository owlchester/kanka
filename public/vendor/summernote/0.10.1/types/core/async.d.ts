/**
 * @method readFileAsDataURL
 *
 * read contents of file as representing URL
 *
 * @param file
 * @return then: dataUrl
 */
export declare function readFileAsDataURL(file: Blob): JQuery.Promise<string, ProgressEvent<FileReader>>;
/**
 * @method createImage
 *
 * create `<image>` from url string
 *
 * @param url
 * @param [param] - not used, but the editor passes what `insertImage` got
 * @return then: $image
 */
export declare function createImage(url: string, param?: unknown): JQuery.Promise<JQuery, JQuery>;
