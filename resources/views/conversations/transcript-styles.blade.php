<style>
    :root {
        color-scheme: light;
        --ink: #1c242e;
        --muted: #515e6b;
        --line: #d9dfe4;
        --accent: #254964;
        --sans: system-ui, sans-serif;
        --serif: Georgia, "Times New Roman", serif;
        --mono: "Courier New", monospace;
        color: var(--ink);
        font: 16px/1.6 var(--sans);
        background: #edf0f3;
    }

    * { box-sizing: border-box; }
    body { margin: 0; }
    a { color: var(--accent); text-underline-offset: .16em; }
    img { max-width: 100%; }

    .toolbar, .sheet { width: min(56rem, 100% - 2rem); margin-inline: auto; }
    .toolbar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-block: 1rem; }
    .toolbar button {
        flex-shrink: 0;
        background: var(--accent);
        color: white;
        border: 0;
        border-radius: .4rem;
        padding: .55rem 1.15rem;
        font: inherit;
        cursor: pointer;
    }

    .sheet {
        padding: clamp(1rem, 6vw, 4rem);
        margin-bottom: 2rem;
        background: white;
        box-shadow: 0 .5rem 2rem #1624311c;
        overflow-wrap: anywhere;
    }

    .masthead { border-block: 3px double var(--accent); padding-block: 1.5rem; margin-bottom: 2rem; text-align: center; }
    .eyebrow, .edition { font: 600 .72rem/1.5 var(--sans); letter-spacing: .16em; text-transform: uppercase; color: var(--muted); }
    .masthead h1 { margin: .3rem 0; font: 700 clamp(2rem, 6vw, 3.5rem)/1.1 var(--serif); }
    .masthead p { margin: 0; }

    .message { margin: 0 0 1rem; }
    .message-heading { margin-bottom: .25rem; }
    .speaker { font-weight: 700; }
    .speaker a { text-decoration: none; color: inherit; }
    .speaker a:hover { text-decoration: underline; }
    .message-time, .game-date, .whisper, .scene-location {
        margin-inline-start: .45em;
        color: var(--muted);
        font: 500 .75rem/1.5 var(--sans);
    }
    .game-date, .whisper { font-weight: 700; }
    .whisper { color: #65417a; }
    .message--whisper { border-inline-start: 2px solid #a789b8; padding-inline-start: .7rem; }
    .message--narrator .message-copy, .message--action .message-copy { font-style: italic; }
    .message-copy > :first-child, .roll-result { margin-top: 0; }
    .message-copy > :last-child, .roll-result { margin-bottom: 0; }
    .message-copy pre { white-space: pre-wrap; }
    .message-copy blockquote { margin-inline: 0; padding-inline-start: 1em; border-inline-start: 2px solid var(--line); }
    .message-copy img { height: auto; }
    .message-copy td, .message-copy th { border-bottom: 1px solid var(--line); padding: .25rem .5rem; }
    .message--scene { margin-block: 2rem 1.5rem; padding-top: .7rem; border-top: 1px solid var(--line); text-align: center; }
    .scene-title { font-size: 1.35em; font-weight: 700; }
    .scene-location { color: var(--accent); }
    .scene-art { display: block; width: 100%; max-height: 13rem; object-fit: cover; margin: .8rem 0 0; }
    .empty { text-align: center; color: var(--muted); }

    .sheet--chat .message:not(.message--scene) { padding-block-end: .75rem; border-bottom: 1px solid var(--line); }
    .sheet--letter { --accent: #704c2d; font: 1.08rem/1.8 var(--serif); }
    .sheet--letter .message { margin-bottom: 1.6rem; }
    .sheet--letter .speaker { font-style: italic; font-size: 1.15em; }
    .sheet--script { font: 1rem/1.45 var(--mono); }
    .sheet--script .message { margin-block-end: 1.4rem; }
    .sheet--script .message--message:not(.message--action) { margin-inline: clamp(0rem, 6vw, 4rem); }
    .sheet--script .speaker, .sheet--script .scene-title { display: block; text-transform: uppercase; letter-spacing: .06em; }
    .sheet--script .message--scene { text-align: start; }
    .sheet--script .message--scene .scene-location { margin-inline-start: 0; }

    @page { margin: 16mm; }
    @media print {
        :root { background: white; font-size: 11pt; }
        .toolbar { display: none; }
        .sheet { width: auto; margin: 0; padding: 0; box-shadow: none; }
        .masthead { break-inside: avoid; break-after: avoid; }
        .masthead h1 { font-size: 26pt; }
        .message-heading { break-after: avoid; }
        .message--scene, .roll-result, .message-copy img { break-inside: avoid; }
        .message-copy p { orphans: 3; widows: 3; }
    }
</style>
