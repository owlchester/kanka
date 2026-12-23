import TomSelect from 'tom-select';
import { createRemotePagination } from './components/tomSelectPagination.js';

window.onEvent(function () {
    initFormMembersSelect();
});

const initFormMembersSelect = () => {
    document.querySelectorAll('.form-members').forEach((form) => {
        if (form.tomselect) {
            return;
        }

        const plugins = ['remove_button', 'no_backspace_delete'];
        if (form.dataset.allowClear === 'true') {
            plugins.push('clear_button');
        }

        const pagination = createRemotePagination(form.dataset.url, { minQueryLength: 2 });
        const ts = new TomSelect(form, {
            plugins,
            maxOptions: pagination.maxOptions,
            score: pagination.score,
            placeholder: form.dataset.placeholder || '',
            allowEmptyOption: true,
            loadThrottle: 500,
            ...(form.closest('dialog') ? { dropdownParent: 'body' } : {}),
            shouldLoad: function (query) {
                return query.length >= 2;
            },
            valueField: 'id',
            labelField: 'text',
            searchField: 'text',
            create: false,
            load: pagination.load,
            render: {
                item: function (data, escape) {
                    return '<div>' + escape(data.text) + '</div>';
                },
            },
        });
        pagination.attach(ts);
    });
};

initFormMembersSelect();
