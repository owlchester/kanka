export async function copyToClipboard(textToCopy, el = document.body) {
    // Navigator clipboard api needs a secure context (https)
    if (navigator.clipboard?.writeText && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(textToCopy);
            return true;
        } catch {
            return false;
        }
    }

    // Use the 'out of viewport hidden text area' trick
    const textArea = document.createElement("textarea");
    textArea.value = textToCopy;

    // Move textarea out of the viewport so it's not visible
    textArea.style.position = "absolute";
    textArea.style.left = "-999999px";

    (el || document.body).append(textArea);
    //document.body.prepend(textArea);
    textArea.select();

    try {
        return Boolean(document.execCommand?.('copy'));
    } catch (error) {
        console.error(error);
        return false;
    } finally {
        textArea.remove();
    }
}
