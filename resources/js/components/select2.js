import TomSelect from "tom-select";
import { createRemotePagination } from "./tomSelectPagination.js";

const resolveDropdownParent = (field) => {
    const attr = field.dataset.dropdownParent;
    if (attr) {
        const el = document.querySelector(attr);
        if (el && el.tagName.toLowerCase() === 'dialog') {
            return 'body';
        }
        return attr;
    }
    return field.closest('dialog') ? 'body' : null;
};

window.initForeignSelect = function () {
    document.querySelectorAll("select.select2").forEach((field) => {
        if (field.tomselect) {
            return;
        }

        if (field.classList.contains("campaign-genres")) {
            new TomSelect(field, {
                maxItems: 3,
                plugins: ["remove_button", "no_backspace_delete"],
            });
            return;
        }

        const url = field.dataset.url;
        const allowClear = field.dataset.allowClear === "true";
        const placeholder = field.dataset.placeholder || "";
        const allowNew = field.dataset.allowNew === "true";
        const dropdownParent = resolveDropdownParent(field);
        const plugins = {
            dropdown_input: {},
        };

        if (field.multiple) {
            plugins.remove_button = {};
            plugins.no_backspace_delete = {};
            if (field.dataset.sortable === "true") {
                plugins.drag_drop = {};
            }
        }
        if (allowClear) {
            plugins.clear_button = {};
        }
        if (url && allowNew) {
            plugins.restore_on_backspace = {
                text: (option) => {
                    const id = String(option.id ?? "");
                    if (id.startsWith("new:")) {
                        return id.slice(4);
                    }

                    return option.text ?? "";
                },
            };
        }

        const baseOptions = {
            plugins,
            placeholder,
            allowEmptyOption: true,
            valueField: "id",
            labelField: "text",
            searchField: "text",
            ...(dropdownParent ? { dropdownParent } : {}),
        };

        if (!url) {
            new TomSelect(field, { ...baseOptions });
            return;
        }

        const pagination = createRemotePagination(url);
        const ts = new TomSelect(field, {
            ...baseOptions,
            maxOptions: pagination.maxOptions,
            score: pagination.score,
            preload: "focus",
            loadThrottle: 500,
            create: allowNew
                ? function (input, callback) {
                      const term = input.trim();
                      if (!term) {
                          return;
                      }
                      callback({
                          id: "new:" + term,
                          text:
                              term + " (" + (field.dataset.newTag || "") + ")",
                      });
                  }
                : false,
            load: pagination.load,
            render: {
                option: function (data, escape) {
                    if (data.image) {
                        return (
                            '<div class="flex gap-2 items-center text-left">' +
                            '<img src="' +
                            escape(data.image) +
                            '" class="rounded-full flex-none w-6 h-6"/>' +
                            '<span class="grow">' +
                            escape(data.text) +
                            "</span>" +
                            "</div>"
                        );
                    }
                    return "<div>" + escape(data.text) + "</div>";
                },
                item: function (data, escape) {
                    return "<div>" + escape(data.text) + "</div>";
                },
            },
        });
        pagination.attach(ts);
    });

    initLocalSelects();
    initColourSelects();
};

const initLocalSelects = () => {
    document.querySelectorAll("select.select2-local").forEach((field) => {
        if (field.tomselect) {
            return;
        }
        new TomSelect(field, {
            placeholder: field.dataset.placeholder || "",
            allowEmptyOption: true,
            plugins: ["clear_button"],
        });
    });
};

const initColourSelects = () => {
    document.querySelectorAll("select.select2-colour").forEach((field) => {
        if (field.tomselect) {
            return;
        }
        new TomSelect(field, {
            placeholder: field.dataset.placeholder || "",
            allowEmptyOption: true,
            render: {
                option: function (data, escape) {
                    if (data.value === "none" || !data.value) {
                        return "<div>" + escape(data.text) + "</div>";
                    }
                    return (
                        '<div class="flex items-center gap-2"><span class="badge label bg-' +
                        escape(data.value) +
                        ' inline-block w-4 h-4 rounded-sm mr-1"> </span>' +
                        escape(data.text) +
                        "</div>"
                    );
                },
                item: function (data, escape) {
                    if (data.value === "none" || !data.value) {
                        return "<div>" + escape(data.text) + "</div>";
                    }
                    return (
                        '<div class="flex items-center gap-2"><span class="badge label bg-' +
                        escape(data.value) +
                        ' inline-block w-4 h-4 rounded-sm mr-1"> </span>' +
                        escape(data.text) +
                        "</div>"
                    );
                },
            },
        });
    });
};
