import { describe, it } from "node:test";
import assert from "node:assert/strict";
import { layoutKinshipGraph } from "./kinshipLayout.js";

describe("layoutKinshipGraph", () => {
    it("returns empty nodes and edges for an empty graph", async () => {
        assert.deepEqual(await layoutKinshipGraph({ people: [] }), { nodes: [], edges: [] });
        assert.deepEqual(await layoutKinshipGraph(null), { nodes: [], edges: [] });
    });

    it("lays out two parents in a union above their child", async () => {
        const graph = {
            people: [
                { id: "p-1", name: "Padme" },
                { id: "p-2", name: "Anakin" },
                { id: "p-3", name: "Luke", is_focus: true },
            ],
            unions: [
                { id: "u-1-2", partners: ["p-1", "p-2"], type: "married" },
            ],
            links: [
                { id: "l-u-1-2-3", union_id: "u-1-2", parent_id: null, child_id: "p-3", kind: "biological" },
            ],
            siblings: [],
        };

        const { nodes, edges } = await layoutKinshipGraph(graph, { direction: "TB" });

        assert.equal(nodes.length, 4);
        assert.equal(edges.length, 3);

        const byId = new Map(nodes.map((n) => [n.id, n]));
        assert.ok(byId.get("p-3").position.y > byId.get("p-1").position.y);
        assert.ok(byId.get("p-3").position.y > byId.get("p-2").position.y);
    });

    it("supports direct single-parent links without a union node and explicit sibling links", async () => {
        const graph = {
            people: [
                { id: "p-1", name: "Vader" },
                { id: "p-2", name: "Luke" },
                { id: "p-3", name: "Leia" },
            ],
            unions: [],
            links: [
                { id: "l-p-1-2", union_id: null, parent_id: "p-1", child_id: "p-2", kind: "adopted" },
            ],
            siblings: [
                { id: "s-2-3", source: "p-2", target: "p-3", kind: "full", label: "Full" },
            ],
            subtypes: { adopted: "Adopted" },
        };

        const { nodes, edges } = await layoutKinshipGraph(graph);

        assert.equal(nodes.length, 3);
        assert.equal(edges.length, 2);

        const lineageEdge = edges.find((e) => e.id === "l-p-1-2");
        assert.equal(lineageEdge.source, "p-1");
        assert.equal(lineageEdge.target, "p-2");
        assert.equal(lineageEdge.label, "Adopted");
        assert.match(lineageEdge.class, /kanka-ft-edge--adopted/);

        const siblingEdge = edges.find((e) => e.id === "s-2-3");
        assert.equal(siblingEdge.label, "Full");
        assert.match(siblingEdge.class, /kanka-ft-edge--sibling/);
    });

    it("propagates edit_url and clickable edge classes only when interactive", async () => {
        const graph = {
            people: [
                { id: "p-1", name: "Anakin", can_edit: true, create_relation_url: "/create/1" },
                { id: "p-2", name: "Padme", can_edit: true, create_relation_url: "/create/2" },
                { id: "p-3", name: "Luke", can_edit: true, create_relation_url: "/create/3" },
            ],
            unions: [
                { id: "u-1-2", partners: ["p-1", "p-2"], type: "married", edit_url: "/edit/u" },
            ],
            links: [
                { id: "l-u-1-2-3", union_id: "u-1-2", parent_id: null, child_id: "p-3", kind: "biological", edit_url: "/edit/l" },
            ],
            siblings: [
                { id: "s-1-3", source: "p-1", target: "p-3", kind: "full", edit_url: "/edit/s" },
            ],
            strings: { add_parent: "Add parent" },
        };

        const interactiveResult = await layoutKinshipGraph(graph, { interactive: true });
        const unionEdge = interactiveResult.edges.find((e) => e.id === "e-u-u-1-2-p-1");
        const lineageEdge = interactiveResult.edges.find((e) => e.id === "l-u-1-2-3");
        const siblingEdge = interactiveResult.edges.find((e) => e.id === "s-1-3");
        const personNode = interactiveResult.nodes.find((n) => n.id === "p-1");

        assert.equal(unionEdge.data.edit_url, "/edit/u");
        assert.match(unionEdge.class, /kanka-ft-edge--clickable/);
        assert.equal(lineageEdge.data.edit_url, "/edit/l");
        assert.match(lineageEdge.class, /kanka-ft-edge--clickable/);
        assert.equal(siblingEdge.data.edit_url, "/edit/s");
        assert.match(siblingEdge.class, /kanka-ft-edge--clickable/);
        assert.equal(personNode.data.interactive, true);
        assert.equal(personNode.data.strings.add_parent, "Add parent");

        const embeddedResult = await layoutKinshipGraph(graph, { interactive: false });
        for (const edge of embeddedResult.edges) {
            assert.doesNotMatch(edge.class, /kanka-ft-edge--clickable/);
        }
    });
});
