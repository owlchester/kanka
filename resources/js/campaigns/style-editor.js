import { EditorView, basicSetup } from 'codemirror';
import { css } from '@codemirror/lang-css';
import { oneDark } from '@codemirror/theme-one-dark';
import { EditorState } from '@codemirror/state';
import { indentWithTab } from '@codemirror/commands';
import { keymap } from '@codemirror/view';
import { search } from '@codemirror/search';

import '../../css/codemirror.css';

const isDarkMode = () => {
    const scheme = document.body?.dataset?.colorScheme || document.documentElement.dataset?.colorScheme;
    if (scheme) {
        return scheme === 'dark';
    }

    return document.documentElement.getAttribute('data-theme')?.includes('dark') ||
        window.matchMedia('(prefers-color-scheme: dark)').matches;
};

const registerStyleEditor = () => {
    document.querySelectorAll('textarea[data-codemirror]').forEach((textarea) => {
        if (textarea.dataset.codemirrorInitialized) {
            return;
        }

        const container = document.createElement('div');
        container.className = 'campaign-style-editor';
        container.setAttribute('aria-label', textarea.getAttribute('aria-label') ?? '');
        textarea.after(container);
        textarea.hidden = true;
        textarea.dataset.codemirrorInitialized = 'true';

        const extensions = [
            basicSetup,
            css(),
            keymap.of([indentWithTab]),
            search({ top: true }),
            EditorView.lineWrapping,
            EditorView.updateListener.of((update) => {
                if (update.docChanged) {
                    textarea.value = update.state.doc.toString();
                }
            }),
        ];

        if (isDarkMode()) {
            extensions.push(oneDark);
        }

        const editorView = new EditorView({
            state: EditorState.create({
                doc: textarea.value,
                extensions,
            }),
            parent: container,
        });

        textarea.form?.addEventListener('submit', () => {
            textarea.value = editorView.state.doc.toString();
        });
    });
};

registerStyleEditor();
