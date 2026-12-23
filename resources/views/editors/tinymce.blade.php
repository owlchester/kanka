@section('scripts')
    @parent
    @vite('resources/js/jquery.js')
    <script>
    window.addEventListener('jquery:ready', function () {
        const script = document.createElement('script');
        script.src = '{{ asset('/build/js/tinymce/tinymce.min.js') }}';
        script.onload = function () {
        var advancedRequest = false;
        var editor_config = {
            path_absolute : "/",
            language: '{{ App::getLocale() == 'en-US' ? 'en' : App::getLocale() }}',
            selector: "textarea.html-editor",
            plugins: [
                "save autosave advlist autolink lists link image hr anchor pagebreak",
                "searchreplace code fullscreen",
                "insertdatetime media nonbreaking table directionality",
                "emoticons paste textcolor colorpicker textpattern",
                "fullpage @if(!empty($campaign)) mention @endif media"
            ],
            toolbar: "undo redo | styleselect | bold italic underline strikethrough forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | hr | link image table media | code fullscreen",
            nanospell_server: "php",
            browser_spellcheck: true,
            relative_urls: false,
            remove_script_host: false,
            branding: false,
            media_live_embeds: true,
            menubar: false,
            content_css: '{{ Vite::asset('resources/css/vendors/tinymce.css') }}',
            extended_valid_elements: "+@[data-mention]",
            @if (!empty($campaign))
            mentions: {
                delimiter: ['@', '#', '['@if(!empty($model) && method_exists($model, 'hasEntity') && $model->hasEntity()), '{'@endif],
                delay: 250,
                source: function(query, process, delimiter) {
                    if (delimiter === '#') {
                        $.getJSON('{{ route('search.calendar-months', $campaign) }}?q='+ query, function(data) {
                            process(data)
                        })
                    } @if(!empty($model) && method_exists($model, 'hasEntity') && $model->hasEntity() && $model->entity)else if(delimiter === '{') {
                        $.getJSON('{{ route('search.attributes', [$campaign, $model->entity]) }}?q='+ query, function(data) {
                            process(data)
                        })
                    }@endif else {
                        if (delimiter === '[') {
                            advancedRequest = true;
                        } else {
                            advancedRequest = false;
                        }
                        $.getJSON('{{ route('search.legacy-mentions', $campaign) }}?q=' + query, function(data) {
                            process(data)
                        })
                    }
                },
                insert: function(item) {
                    // Attribute
                    if (item.value) {
                        @if (auth()->user()->alwaysAdvancedMentions())
                            return '{attribute:' + item.id + '}';
                        @else
                            return '<a href="#" class="attribute attribute-mention" data-attribute="{attribute:' + item.id + '}">{' + item.name + '}</a>'
                        @endif
                    }
                    else if (item.id) {
                        var mention = '[' + item.model_type + ':' + item.id + ']';
                        @if (auth()->user()->alwaysAdvancedMentions())
                        return mention;
                        @else
                        if (advancedRequest) {
                            return mention;
                        }
                        return '<a href="#" class="mention" data-mention="' + mention + '">' + item.fullname + '</a>';
                        @endif
                    }
                    else if (item.url) {
                        if (item.tooltip) {
                            var str = '<a href="' + item.url + '" data-title="' + item.tooltip.replace(/["]/g, '\'') + '" data-toggle="tooltip" data-html="true" >' + item.fullname + '</a>';
                            return str;
                        }
                        return '<a href="' + item.url + '">' + item.fullname + '</a>';
                    }
                    else if (item.inject) {
                        return item.inject;
                    }
                    return item.fullname;
                },
                renderDropdown: function() {
                    return '<ul class="rte-autocomplete absolute empty:hidden min-w-48 max-w-sm max-h-64 overflow-y-auto bg-base-100 text-base-content shadow-lg rounded-lg list-none p-1 m-0 border border-base-300"></ul>';
                },
                render: function(item) {
                    var liClass = 'rounded-md hover:bg-base-200 [&.active]:bg-primary [&.active]:text-primary-content';
                    var linkClass = 'flex items-center gap-2 px-2 py-1.5 text-sm no-underline text-inherit cursor-pointer';
                    if (item.value) {
                        return '<li class="' + liClass + '"><a href="javascript:;" class="' + linkClass + '"><span>' + item.name + (item.value ? ' (' + item.value + ')' : '') + '</span></a></li>';
                    }
                    return '<li class="' + liClass + '">' +
                        '<a href="javascript:;" class="' + linkClass + '">' + (item.image ? item.image : '') + '<span>' + item.fullname + (item.type ? ' (' + item.type + ')' : '') + '</span></a>' +
                        '</li>';
                }
            },
            @endif
            setup: function (editor) {
                editor.on('init', function () {
                    var style = getComputedStyle(document.documentElement);
                    var vars = ['--mention-background', '--mention-text', '--p', '--pc'];
                    var declarations = vars
                        .map(function (v) { return { name: v, value: style.getPropertyValue(v).trim() }; })
                        .filter(function (entry) { return entry.value !== ''; })
                        .map(function (entry) { return entry.name + ': ' + entry.value; })
                        .join('; ');
                    if (declarations) {
                        editor.dom.addStyle(':root { ' + declarations + ' }');
                    }
                });
            },
            save_onsavecallback: function () {
                // Set the global dirty check off
                window.entityFormHasUnsavedChanges = false;
                tinymce.activeEditor.setDirty(false);
                document.querySelector("form[data-shortcut='1']")?.requestSubmit();
            }
        };

        tinymce.init(editor_config);
        };
        document.head.append(script);
    }, { once: true });
    </script>
@endsection
