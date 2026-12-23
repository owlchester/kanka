<template>
    <div class="kanka-ft-canvas relative h-full w-full">
        <div class="absolute top-2 right-2 z-10 flex items-center gap-1">
            <button
                type="button"
                class="btn2 btn-default btn-xs"
                :title="direction === 'TB' ? graph.strings?.direction_lr : graph.strings?.direction_tb"
                :aria-label="direction === 'TB' ? graph.strings?.direction_lr : graph.strings?.direction_tb"
                @click="toggleDirection"
            >
                <i
                    class="fa-regular"
                    :class="direction === 'TB' ? 'fa-arrow-down-short-wide' : 'fa-arrow-right-long'"
                    aria-hidden="true"
                ></i>
            </button>
        </div>

        <VueFlow
            :nodes="nodes"
            :edges="edges"
            :min-zoom="0.2"
            :max-zoom="2"
            :nodes-draggable="false"
            :nodes-connectable="false"
            :elements-selectable="false"
            class="h-full w-full"
            @node-double-click="onNodeDoubleClick"
            @edge-click="onEdgeClick"
        >
            <template #node-person="nodeProps">
                <KinshipPersonNode v-bind="nodeProps" />
            </template>
            <template #node-union="nodeProps">
                <KinshipUnionNode v-bind="nodeProps" />
            </template>

            <Controls :show-interactive="false" />
        </VueFlow>
    </div>
</template>

<script setup>
import { nextTick, ref, watch } from "vue";
import { VueFlow, useVueFlow } from "@vue-flow/core";
import { Controls } from "@vue-flow/controls";
import { layoutKinshipGraph } from "../../relations/kinshipLayout.js";
import KinshipPersonNode from "./KinshipPersonNode.vue";
import KinshipUnionNode from "./KinshipUnionNode.vue";

const props = defineProps({
    graph: { type: Object, required: true },
    embedded: { type: Boolean, default: false },
});

const nodes = ref([]);
const edges = ref([]);
const direction = ref("TB");
const { fitView } = useVueFlow();

let layoutToken = 0;

async function computeLayout() {
    const token = ++layoutToken;
    const result = await layoutKinshipGraph(props.graph, {
        direction: direction.value,
        compact: props.embedded,
        interactive: !props.embedded,
    });
    if (token !== layoutToken) {
        return;
    }
    nodes.value = result.nodes;
    edges.value = result.edges;

    await nextTick();
    fitView({ padding: 0.18, duration: 200 });
}

function toggleDirection() {
    direction.value = direction.value === "TB" ? "LR" : "TB";
    computeLayout();
}

function onNodeDoubleClick({ node }) {
    if (node?.type === "person" && node.data?.person?.map_url) {
        window.location.href = node.data.person.map_url;
    }
}

function onEdgeClick({ edge }) {
    if (props.embedded) {
        return;
    }
    const editUrl = edge?.data?.edit_url;
    if (editUrl) {
        window.openDialog?.("primary-dialog", editUrl);
    }
}

watch(() => props.graph, computeLayout, { immediate: true });
</script>
