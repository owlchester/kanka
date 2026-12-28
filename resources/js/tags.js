import TomSelect from 'tom-select';
import { createRemotePagination } from './components/tomSelectPagination.js';

window.initTags = function () {
    document.querySelectorAll('select.form-tags')?.forEach(function (ele) {
        if (ele.tomselect) {
            return;
        }

        const allowNew = ele.dataset.allowNew === 'true';
        const plugins = ['dropdown_input', 'remove_button', 'no_backspace_delete'];
        if (allowNew) {
            plugins.push('restore_on_backspace');
        }
        if (ele.dataset.allowClear === 'true') {
            plugins.push('clear_button');
        }

        const pagination = createRemotePagination(ele.dataset.url);
        const ts = new TomSelect(ele, {
            plugins,
            maxOptions: pagination.maxOptions,
            score: pagination.score,
            allowEmptyOption: true,
            preload: 'focus',
            loadThrottle: 500,
            valueField: 'id',
            labelField: 'text',
            searchField: 'text',
            placeholder: ele.dataset.placeholder || '',
            ...(ele.closest('dialog') ? { dropdownParent: 'body' } : {}),
            create: allowNew ? function (input, callback) {
                const term = input.trim();
                if (!term) { return; }
                callback({ id: term, text: term, newTag: true });
            } : false,
            load: pagination.load,
            render: {
                option: function (data, escape) {
                    const colourStyle = data.colour_style || data.colourStyle;
                    if (colourStyle || data.colour) {
                        const style = colourStyle || ('background-color: ' + escape(data.colour) + '; color: #fff;');
                        return '<div class="flex gap-2 items-center text-left">'
                            + '<span class="rounded-full flex-none w-6 h-6" style="' + style + '"></span>'
                            + '<span class="grow">' + escape(data.text) + '</span>'
                            + '</div>';
                    }
                    return '<div class="block grow text-left">' + escape(data.text) + '</div>';
                },
                item: function (data, escape) {
                    const div = document.createElement('div');
                    if (data.newTag) {
                        div.title = ele.dataset.newTag || '';
                        div.innerHTML = escape(data.text) + ' <i class="fa-solid fa-flag" aria-hidden="true"></i>';
                    } else {
                        div.innerHTML = escape(data.text);
                    }
                    const colourStyle = data.colour_style || data.colourStyle;
                    if (colourStyle) {
                        div.setAttribute('style', colourStyle);
                    } else if (data.colour) {
                        div.style.backgroundColor = data.colour;
                        div.style.color = '#fff';
                    }
                    div.classList.add('text-left');
                    return div;
                },
            },
        });
        pagination.attach(ts);
    });

    document.querySelectorAll('select.position-dropdown')?.forEach(function (ele) {
        if (ele.tomselect) {
            return;
        }
        new TomSelect(ele, {
            plugins: ['remove_button', 'clear_button', 'no_backspace_delete', 'restore_on_backspace'],
            placeholder: ele.dataset.placeholder || '',
            allowEmptyOption: true,
            dropdownParent: ele.dataset.dropdownParent || null,
            create: function (input, callback) {
                const term = input.trim();
                if (!term) { return; }
                callback({ value: term, text: term });
            },
        });
    });
};

window.initTags();
