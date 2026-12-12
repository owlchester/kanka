<template>
    <div class="flex flex-col gap-2 px-4 py-2" ref="resultsRef">
        <template v-if="mode === 'fulltext' && premiumLocked">
            <div class="rounded-xl border-primary/60 border bg-box flex lg:justify-between lg:items-center gap-4 p-4 flex-col lg:flex-row">
                <div class="flex items-center gap-2 md:gap-4">
                    <div class="rounded-full bg-primary text-primary-content w-6 h-6 flex items-center justify-center flex-none">
                        <i class="fa-regular fa-gem" aria-hidden="true"></i>
                    </div>
                    <div>
                        <span v-if="texts.fulltext_premium_title" class="font-bold">{{ texts.fulltext_premium_title }}</span>
                        <span>{{ ' ' + (texts.fulltext_premium_message || '') }}</span>
                    </div>
                </div>
                <a
                    v-if="texts.fulltext_premium_cta_url && texts.fulltext_premium_cta_label"
                    :href="texts.fulltext_premium_cta_url"
                    class="text-primary font-semibold flex-none"
                >
                    {{ texts.fulltext_premium_cta_label }}
                    <i class="fa-regular fa-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </template>
        <template v-else>
        <div v-if="mode === 'fulltext' && maintenanceMessage" class="alert alert-info" role="status">{{ maintenanceMessage }}</div>

        <!-- Rest state: no query -->
        <template v-if="!hasQuery">
            <div v-if="recent.length > 0" class="flex flex-col">
                <div class="uppercase text-neutral-content text-xs py-2">{{ texts.recents }}</div>
                <a
                    v-for="(item, i) in recent"
                    :key="'recent-' + item.id"
                    :href="item.link || item.url"
                    data-nav-item
                    class="cursor-pointer flex items-center gap-2 rounded-lg p-2 border border-base-100"
                    :class="{ 'border-base-300': focusedIndex === i }"
                    @click="openItem(item)"
                    @mouseenter="focusedIndex = i"
                >
                    <img v-if="item.image" :src="item.image" class="rounded-full w-8 h-8" alt="" />
                    <span v-else class="cmd-avatar cmd-avatar-placeholder"></span>

                    <div class="flex gap-2 items-center min-w-0">
                        <span class="cmd-item-name font-normal">{{ item.name }}</span>
                        <span class="cmd-item-type text-neutral-content text-xs uppercase">{{ item.type }}</span>
                    </div>
                </a>
            </div>

            <div v-if="bookmarks.length > 0" class="flex flex-col gap-0">
                <div class="text-neutral-content text-xs uppercase">{{ texts.bookmarks }}</div>
                <a
                    v-for="(item, i) in bookmarks"
                    :key="'bookmark-' + i"
                    :href="item.url"
                    data-nav-item
                    class="cursor-pointer flex items-center gap-2 rounded-lg p-2 border border-base-100"
                    :class="{ 'border-base-300 shadow-xs': focusedIndex === recent.length + i }"
                    @mouseenter="focusedIndex = recent.length + i"
                >
                    <span class="cmd-item-icon"><i :class="item.icon"></i></span>
                    <span class="cmd-item-name">{{ item.text }}</span>
                </a>
            </div>

            <div v-if="indexes.length > 0" class="flex flex-col">
                <div class="text-neutral-content text-xs uppercase">{{ texts.index }}</div>
                <a
                    v-for="(item, i) in indexes"
                    :key="'index-' + i"
                    :href="item.url"
                    data-nav-item
                    class="cursor-pointer flex items-center gap-2 rounded-lg p-2 border border-base-100"
                    :class="{ 'border-base-300 shadow-xs': focusedIndex === recent.length + bookmarks.length + i }"
                    @mouseenter="focusedIndex = recent.length + bookmarks.length + i"
                >
                    <span class="cmd-item-icon"><i :class="item.icon"></i></span>
                    <span class="cmd-item-name">{{ item.name }}</span>
                </a>
            </div>
        </template>

        <!-- Name search results -->
        <template v-else-if="mode === 'name'">
            <div v-if="loading" class="cmd-loading">
                <i class="fa-solid fa-spinner fa-spin"></i>
            </div>
            <template v-else>
                <div v-if="typeSummary.length > 0" class="flex flex-wrap gap-1.5 pb-2">
                    <span class="uppercase text-neutral-content text-xs self-center mr-1">{{ texts.results }}</span>
                    <span
                        v-for="group in typeSummary"
                        :key="group.type"
                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-base-200 text-xs"
                    >
                        <i :class="group.icon" class="text-xs"></i>
                        {{ group.type }}
                        <span class="text-neutral-content">{{ group.count }}</span>
                    </span>
                </div>

                <div v-if="entities.length > 0" class="flex flex-col">
                    <div
                        v-for="(item, i) in entities"
                        :key="'entity-' + item.id"
                        data-nav-item
                        class="flex items-center rounded-lg border border-base-100"
                        :class="{ 'border-base-300 shadow-xs': focusedIndex === i }"
                        @mouseenter="focusedIndex = i"
                    >
                        <a
                            :href="item.link || item.url"
                            class="cursor-pointer flex items-center gap-2 p-2 flex-1 min-w-0"
                            @click="openItem(item)"
                        >
                            <img v-if="item.image" :src="item.image" class="rounded-full w-8 h-8" alt="" />
                            <span v-else class="cmd-avatar cmd-avatar-placeholder"></span>
                            <div class="flex gap-2 items-center min-w-0">
                                <span class="cmd-item-name font-normal">{{ item.name }}</span>
                                <span class="cmd-item-type text-neutral-content text-xs uppercase">{{ item.type }}</span>
                            </div>
                        </a>
                        <a v-if="item.action" :href="item.action.url" class="btn2 btn-sm mr-2 shrink-0">{{ item.action.name }}</a>
                    </div>
                </div>

                <div v-if="pages.length > 0">
                    <div class="text-neutral-content text-xs uppercase">{{ texts.pages }}</div>
                    <a
                        v-for="(item, i) in pages"
                        :key="'page-' + i"
                        :href="item.url"
                        data-nav-item
                        class="cursor-pointer flex items-center gap-2 rounded-lg p-2 border border-base-100"
                        :class="{ 'border-base-300 shadow-xs': focusedIndex === entities.length + i }"
                        @mouseenter="focusedIndex = entities.length + i"
                    >
                        <span class="cmd-item-icon"><i :class="item.icon"></i></span>
                        <span class="cmd-item-name">{{ item.name }}</span>
                    </a>
                </div>

                <div v-if="entities.length === 0 && pages.length === 0" class="text-neutral-content text-center" v-html="noResultsHtml"></div>
            </template>
        </template>

        <!-- Full-text results -->
        <template v-else-if="mode === 'fulltext' && !maintenanceMessage">
            <div v-if="loading" class="cmd-loading">
                <i class="fa-solid fa-spinner fa-spin"></i>
            </div>
            <template v-else>
                <div v-if="results.length > 0">
                    <div v-if="typeSummary.length > 0" class="flex flex-wrap gap-1.5 pb-2">
                        <span class="uppercase text-neutral-content text-xs self-center mr-1">{{ texts.matches }}</span>
                        <span
                            v-for="group in typeSummary"
                            :key="group.type"
                            class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-base-200 text-xs"
                        >
                            <i :class="group.icon" class="text-xs"></i>
                            {{ group.type }}
                            <span class="text-neutral-content">{{ group.count }}</span>
                        </span>
                    </div>

                    <div class="flex flex-col">
                        <div
                            v-for="(item, i) in results"
                            :key="'result-' + item.id"
                            data-nav-item
                            class="flex items-center rounded-lg border border-base-100"
                            :class="{ 'border-base-300 shadow-xs': focusedIndex === i }"
                            @mouseenter="focusedIndex = i"
                        >
                            <a
                                :href="resultUrl(item)"
                                class="cursor-pointer flex items-center gap-2 p-2 flex-1 min-w-0"
                                @click="openItem(item)"
                            >
                                <img v-if="item.image" :src="item.image" class="rounded-full w-8 h-8" alt="" />
                                <span v-else class="cmd-avatar cmd-avatar-placeholder"></span>
                                <span class="cmd-item-meta flex gap-1 flex-col min-w-0 flex-1 text-left">
                                    <div class="flex gap-2 items-center">
                                        <span class="cmd-item-name font-normal">{{ item.name }}</span>
                                        <span class="cmd-item-type text-neutral-content text-xs uppercase">{{ item.type }}</span>
                                    </div>
                                    <span v-if="item.snippet" class="block text-neutral-content text-xs truncate max-w-2xl" v-html="item.snippet"></span>
                                </span>
                            </a>
                            <a v-if="item.action" :href="item.action.url" class="btn2 btn-sm mr-2 shrink-0">{{ item.action.name }}</a>
                        </div>
                    </div>
                </div>

                <div v-if="pages.length > 0">
                    <div class="text-neutral-content text-xs uppercase">{{ texts.pages }}</div>
                    <a
                        v-for="(item, i) in pages"
                        :key="'page-' + i"
                        :href="item.url"
                        data-nav-item
                        class="cursor-pointer flex items-center gap-2 rounded-lg p-2 border border-base-100"
                        :class="{ 'border-base-300 shadow-xs': focusedIndex === results.length + i }"
                        @mouseenter="focusedIndex = results.length + i"
                    >
                        <span class="cmd-item-icon"><i :class="item.icon"></i></span>
                        <span class="cmd-item-name">{{ item.name }}</span>
                    </a>
                </div>

                <div v-if="results.length === 0 && pages.length === 0" class="text-neutral-content text-center" v-html="noResultsHtml"></div>
            </template>
        </template>
        </template>
    </div>
</template>

<script>
export default {
    name: 'CommandResults',

    props: {
        mode: { type: String, default: 'name' },
        maintenanceMessage: { type: String, default: '' },
        premiumLocked: { type: Boolean, default: false },
        query: { type: String, default: '' },
        loading: { type: Boolean, default: false },
        recent: { type: Array, default: () => [] },
        bookmarks: { type: Array, default: () => [] },
        indexes: { type: Array, default: () => [] },
        entities: { type: Array, default: () => [] },
        pages: { type: Array, default: () => [] },
        results: { type: Array, default: () => [] },
        texts: {
            type: Object,
            default: () => ({
                recents: 'Recent',
                bookmarks: 'Bookmarks',
                index: 'Quick jump',
                results: 'Entries',
                pages: 'Pages',
                entries: 'Entries',
                no_results: 'No results found',
            }),
        },
    },

    data() {
        return {
            focusedIndex: 0,
        };
    },

    computed: {
        hasQuery() {
            return this.query.length >= 2;
        },

        noResultsHtml() {
            const escaped = this.query
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
            return (this.texts.no_results || 'No results for :term')
                .replace(':term', `<span class="text-base-content font-semibold">"${escaped}"</span>`);
        },

        typeSummary() {
            const items = this.mode === 'fulltext' ? this.results : this.entities;
            const map = {};
            for (const item of items) {
                if (!item.type) {
                    continue;
                }
                if (!map[item.type]) {
                    map[item.type] = { type: item.type, icon: item.icon || '', count: 0 };
                }
                map[item.type].count++;
            }
            return Object.values(map);
        },

        flatItems() {
            if (this.mode === 'fulltext' && this.premiumLocked) {
                return [];
            }
            if (!this.hasQuery) {
                return [
                    ...this.recent,
                    ...this.bookmarks.map(b => ({ ...b, link: b.url })),
                    ...this.indexes.map(ix => ({ ...ix, link: ix.url })),
                ];
            }
            if (this.mode === 'name') {
                return [
                    ...this.entities,
                    ...this.pages.map(p => ({ ...p, link: p.url })),
                ];
            }
            return [
                ...this.results,
                ...this.pages.map(p => ({ ...p, link: p.url, isPage: true })),
            ];
        },
    },

    watch: {
        query() {
            this.focusedIndex = 0;
        },
        mode() {
            this.focusedIndex = 0;
        },
    },

    methods: {
        navigate(direction) {
            const max = this.flatItems.length - 1;
            this.focusedIndex = Math.max(0, Math.min(max, this.focusedIndex + direction));
            this.$nextTick(() => {
                const items = this.$el.querySelectorAll('[data-nav-item]');
                items[this.focusedIndex]?.scrollIntoView({ block: 'nearest' });
            });
        },

        submit() {
            const item = this.flatItems[this.focusedIndex];
            if (!item) {
                return;
            }
            const url = this.resultUrl(item);
            if (!url) {
                return;
            }
            this.openItem(item);
            window.location.href = url;
        },

        openItem(item) {
            if (item.log_url) {
                fetch(item.log_url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                });
            }
        },

        resultUrl(item) {
            const url = item.link || item.url;
            if (!url || this.mode !== 'fulltext' || item.isPage) {
                return url;
            }

            try {
                const resultUrl = new URL(url, window.location.origin);
                resultUrl.searchParams.set('highlight', this.query.trim());
                return resultUrl.toString();
            } catch {
                return url;
            }
        },
    },
};
</script>
