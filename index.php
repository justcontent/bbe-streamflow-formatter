<?php
declare(strict_types=1);

$p1Errors = [
    'TS Sync Loss',
    'PAT Interval Error',
    'PAT Table ID Error',
    'PAT Scrambled',
    'PAT PID Interface',
    'CC Error Duplicate Packet',
    'CC Error Missing Packet',
    'PMT Interval Error',
    'PMT PAT Error',
    'PMT Scrambled',
    'PID Error',
];

$p2Errors = [
    'Transport Error',
    'CRC Error',
    'PCR Interval Error',
    'PCR Discontinuity Error',
    'PCR Accuracy Error',
    'PTS Error',
    'CAT Scrambled',
    'CAT Present',
];

function escape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function renderErrors(array $errors, string $priority): void
{
    foreach ($errors as $index => $label) {
        $id = strtolower($priority) . '-' . $index;
        ?>
        <div class="error-item">
            <label class="check" for="<?= escape($id) ?>">
                <input
                    id="<?= escape($id) ?>"
                    type="checkbox"
                    class="error-toggle"
                    data-priority="<?= escape($priority) ?>"
                    data-label="<?= escape($label) ?>"
                    aria-controls="<?= escape($id) ?>-info"
                >
                <span><?= escape($label) ?></span>
            </label>

            <div class="error-detail" hidden>
                <label class="sr-only" for="<?= escape($id) ?>-info">
                    <?= escape($label) ?> details
                </label>
                <input
                    id="<?= escape($id) ?>-info"
                    class="error-info"
                    type="text"
                    placeholder="Details, e.g. 68/40ms or PID 256"
                    maxlength="250"
                >
            </div>
        </div>
        <?php
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>BBE Streamflow Checks</title>

    <script>
        try {
            if (localStorage.getItem('streamflow-theme') === 'light') {
                document.documentElement.dataset.theme = 'light';
            }
        } catch {}
    </script>

    <style>
        :root {
            color-scheme: dark;

            --yellow: #FFFA00;
            --black: #1A1A1C;
            --white: #FFFFFF;
            --grey-1: #F1F1F2;
            --grey-2: #868A8C;
            --grey-3: #3E4344;

            --bg: var(--black);
            --panel: #242426;
            --input: #303335;
            --border: #555B5D;
            --text: var(--white);
            --muted: #C9CBCD;
            --accent: var(--yellow);
            --on-accent: var(--black);

            --good: #7BDFAD;
            --warn: #FFD178;
            --bad: #FF8B97;
        }

        :root[data-theme="light"] {
            color-scheme: light;

            --bg: var(--grey-1);
            --panel: var(--white);
            --input: var(--grey-1);
            --border: var(--grey-2);
            --text: var(--black);
            --muted: #54585A;
            --accent: var(--black);
            --on-accent: var(--yellow);

            --good: #08783E;
            --warn: #8A5A00;
            --bad: #C0273F;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font: 15px/1.5 Arial, Helvetica, sans-serif;
            border-top: 6px solid var(--yellow);
        }

        main {
            max-width: 1380px;
            margin: auto;
            padding: 28px 20px;
        }

        h1 {
            display: inline-block;
            margin: 0;
            padding-bottom: 9px;
            border-bottom: 5px solid var(--yellow);
            font-size: clamp(25px, 4vw, 32px);
            font-weight: 800;
            letter-spacing: -0.035em;
        }

        h2 {
            margin: 0;
            font-size: 19px;
            font-weight: 750;
        }

        .toolbar {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 26px;
        }

        .heading-block { max-width: 680px; }

        .intro {
            margin: 12px 0 0;
            color: var(--muted);
        }

        .help-note {
            padding: 9px 12px;
            border: 1px solid var(--yellow);
            background: var(--panel);
            color: var(--text);
            font-size: 13px;
            font-weight: 700;
        }

        .layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            gap: 24px;
            align-items: start;
        }

        details, .output-panel {
            border: 1px solid var(--border);
            border-radius: 8px;
            background: var(--panel);
        }

        details { margin-bottom: 12px; }

        summary {
            padding: 16px;
            cursor: pointer;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        summary::marker { color: var(--accent); }

        .section-body { padding: 0 16px 18px; }

        .fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .field > label {
            display: block;
            margin-bottom: 6px;
            color: var(--muted);
            font-size: 13px;
        }

        input[type="text"],
        input[type="number"],
        select,
        textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 5px;
            background: var(--input);
            color: var(--text);
            font: inherit;
        }

        textarea { resize: vertical; }

        input:focus-visible,
        select:focus-visible,
        textarea:focus-visible,
        button:focus-visible,
        summary:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 3px;
        }

        input[type="checkbox"] {
            width: 17px;
            height: 17px;
            margin: 0;
            accent-color: var(--accent);
            flex-shrink: 0;
        }

        .check {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }

        .connection { margin-top: 18px; }
        .error-item + .error-item { margin-top: 12px; }
        .error-detail { margin: 8px 0 0 27px; }
        [hidden] { display: none !important; }

        .hint {
            margin: 0 0 16px;
            color: var(--muted);
            font-size: 13px;
        }

        .pid-options, .decoder-details {
            display: grid;
            gap: 16px;
        }

        .decoder-details { margin-top: 16px; }

        fieldset {
            border: 0;
            padding: 0;
            margin: 0;
            min-width: 0;
        }

        fieldset:disabled { opacity: .45; }

        button {
            border: 0;
            border-radius: 4px;
            padding: 10px 14px;
            background: var(--yellow);
            color: var(--black);
            cursor: pointer;
            font: inherit;
            font-weight: 750;
        }

        button:hover:not(:disabled) { filter: brightness(.94); }
        button:disabled { opacity: .45; cursor: not-allowed; }

        .secondary {
            background: transparent;
            border: 1px solid var(--border);
            color: var(--text);
        }

        .matrix-panel { margin-bottom: 24px; }
        .matrix-toolbar { padding: 0 16px 12px; }

        .matrix-wrap {
            padding: 0 16px 16px;
            overflow-x: auto;
        }

        .matrix {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .matrix th, .matrix td {
            padding: 8px 10px;
            text-align: left;
            vertical-align: top;
            border-bottom: 1px solid var(--border);
        }

        .matrix th {
            color: var(--muted);
            font-size: 12px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .matrix .group-start td {
            border-top: 2px solid var(--border);
        }

        .matrix .decoder-cell { white-space: pre-wrap; }
        .pid-flag { display: inline-block; margin-right: 10px; }

        .matrix-link {
            padding: 0;
            background: none;
            color: var(--accent);
            text-decoration: underline;
            white-space: nowrap;
        }

        .count {
            color: var(--muted);
            font-size: 13px;
            font-weight: 400;
        }

        .channel-toolbar { margin-bottom: 16px; }
        .channel-card { margin-bottom: 16px; }

        .channel-card > summary {
            position: relative;
            padding: 18px 100px 18px 18px;
            font-size: 16px;
        }

        .channel-content { padding: 0 14px 14px; }
        .channel-content details { background: var(--input); }

        .remove-channel {
            position: absolute;
            top: 50%;
            right: 12px;
            transform: translateY(-50%);
            padding: 6px 10px;
            background: transparent;
            border: 1px solid var(--border);
            color: var(--bad);
            font-size: 13px;
        }

        .output-panel {
            position: sticky;
            top: 20px;
            padding: 20px;
            min-width: 0;
        }

        .output-header {
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .copy-options { margin-bottom: 16px; font-size: 13px; }

        #report {
            margin: 0;
            padding: 18px;
            border: 1px solid var(--border);
            border-radius: 6px;
            background: var(--input);
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            font: 14px/1.9 ui-monospace, Consolas, monospace;
        }

        .report-title { font-weight: 700; color: var(--text); }
        .good { color: var(--good); }
        .warning { color: var(--warn); }
        .error { color: var(--bad); }
        .neutral { color: var(--muted); }
        .status { color: var(--muted); font-size: 13px; }

        #copy-status { min-height: 24px; margin: 10px 0; }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        @media (max-width: 900px) {
            .layout { grid-template-columns: 1fr; }
            .output-panel { position: static; }
        }

        @media (max-width: 420px) {
            .fields { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<main>
    <header class="page-header">
        <div class="heading-block">
            <h1>BBE Streamflow Checks</h1>
            <p class="intro">
                To help format a quick and easy message when Bangor MCR asks
                for Streamflow checks. Nothing is held online. It's all local.
            </p>
        </div>

        <div class="toolbar">
            <span class="help-note">!</span>
            <button id="theme-toggle" class="secondary" type="button">
                Use light theme
            </button>
        </div>
    </header>

    <noscript><p>This tool requires JavaScript.</p></noscript>

    <details class="matrix-panel">
        <summary>
            Channel summary <span id="matrix-count" class="count"></span>
        </summary>

        <div class="toolbar matrix-toolbar">
            <button id="copy-summary" type="button">Copy channel summary</button>
            <button id="copy-grouped" class="secondary" type="button">
                Copy grouped overview
            </button>
            <span id="summary-status" class="status" role="status"></span>
        </div>

        <div class="matrix-wrap">
            <p class="hint">
                Sorted by channel number across datacentres.
                Grouped overview copies matching channel numbers only.
                Empty Bitrate and Decoder columns are hidden.
            </p>

            <p id="matrix-empty" class="hint" hidden>No channels added.</p>

            <table id="matrix-table" class="matrix">
                <thead>
                    <tr>
                        <th scope="col">Channel</th>
                        <th scope="col">P1</th>
                        <th scope="col">P2</th>
                        <th scope="col">PIDs</th>
                        <th scope="col" id="th-bitrate">Bitrate</th>
                        <th scope="col" id="th-decoder">Decoder</th>
                    </tr>
                </thead>
                <tbody id="matrix-body"></tbody>
            </table>
        </div>
    </details>

    <div class="layout">
        <section aria-label="Channel checks">
            <div class="toolbar channel-toolbar">
                <button id="add-channel" type="button">+ Add channel</button>
                <span id="channel-count" class="count"></span>
            </div>

            <div id="channels"></div>

            <template id="channel-template">
                <form id="stream-form">
                    <details open>
                        <summary>Source</summary>

                        <div class="section-body">
                            <div class="fields">
                                <div class="field">
                                    <label for="datacentre">Datacentre</label>
                                    <select id="datacentre">
                                        <option>INX</option>
                                        <option>CHE</option>
                                    </select>
                                </div>

                                <div class="field">
                                    <label for="region">StreamFlow Region</label>
                                    <select id="region">
                                        <option>EU</option>
                                        <option>US</option>
                                        <option>ASIA</option>
                                    </select>
                                </div>

                                <div class="field">
                                    <label for="channel">Channel Number</label>
                                    <input
                                        id="channel"
                                        type="text"
                                        placeholder="28"
                                        maxlength="30"
                                        autocomplete="off"
                                    >
                                </div>
                            </div>

                            <label class="check connection">
                                <input id="connected" type="checkbox" checked>
                                <span>Connected</span>
                            </label>
                        </div>
                    </details>

                    <fieldset id="test-fields" aria-label="Stream test details">
                        <details>
                            <summary>ETR290 Priority 1</summary>
                            <div class="section-body">
                                <p class="hint">No selections means no P1 errors.</p>
                                <?php renderErrors($p1Errors, 'P1'); ?>
                            </div>
                        </details>

                        <details>
                            <summary>ETR290 Priority 2</summary>
                            <div class="section-body">
                                <p class="hint">No selections means no P2 errors.</p>
                                <?php renderErrors($p2Errors, 'P2'); ?>
                            </div>
                        </details>

                        <details>
                            <summary>PIDs</summary>
                            <div class="section-body pid-options">
                                <label class="check">
                                    <input id="pcr-video" type="checkbox">
                                    <span>PCR on Video PID?</span>
                                </label>

                                <label class="check">
                                    <input id="pid-mezz" type="checkbox">
                                    <span>PID Mezz Structure Correct to DAZN Spec?</span>
                                </label>

                                <p class="hint">
                                    Tick to confirm. Unchecked means not confirmed.
                                </p>
                            </div>
                        </details>

                        <details>
                            <summary>Bitrate</summary>
                            <div class="section-body fields">
                                <div class="field">
                                    <label for="bitrate">Bitrate at testing (Mbps)</label>
                                    <input
                                        id="bitrate"
                                        type="number"
                                        min="0"
                                        step="any"
                                        placeholder="10"
                                    >
                                </div>

                                <div class="field">
                                    <label for="rate-mode">Bitrate mode</label>
                                    <select id="rate-mode">
                                        <option value="">Select…</option>
                                        <option>CBR</option>
                                        <option>VBR</option>
                                    </select>
                                </div>
                            </div>
                        </details>

                        <details>
                            <summary>Decoder</summary>
                            <div class="section-body">
                                <div class="field">
                                    <label for="decoder-routing">Routing status</label>
                                    <select id="decoder-routing">
                                        <option value="unrouted">Unrouted</option>
                                        <option value="routed">Routed</option>
                                    </select>
                                </div>

                                <div id="decoder-details" class="decoder-details" hidden>
                                    <div class="field">
                                        <label for="decoder-number">
                                            Decoder number — BAN DEC XX
                                        </label>
                                        <input
                                            id="decoder-number"
                                            type="text"
                                            placeholder="05"
                                            maxlength="30"
                                        >
                                    </div>

                                    <label class="check">
                                        <input id="decoder-clean" type="checkbox">
                                        <span>Decoder clean?</span>
                                    </label>

                                    <div id="decoder-issues-wrapper" class="field">
                                        <label for="decoder-issues">Issues / alarms</label>
                                        <textarea
                                            id="decoder-issues"
                                            rows="4"
                                            maxlength="2000"
                                            placeholder="Text shown after BAN DEC XX: …"
                                        ></textarea>
                                    </div>
                                </div>
                            </div>
                        </details>
                    </fieldset>
                </form>
            </template>
        </section>

        <section class="output-panel" aria-labelledby="output-heading">
            <div class="toolbar output-header">
                <h2 id="output-heading">Overview</h2>
                <div class="toolbar">
                    <button id="copy-rich" type="button">Copy for Teams</button>
                    <button id="copy-plain" class="secondary" type="button">
                        Copy plain text
                    </button>
                </div>
            </div>

            <label class="check copy-options">
                <input id="status-markers" type="checkbox" checked>
                <span>Include status symbols</span>
            </label>

            <pre id="report"></pre>
            <div id="copy-status" class="status" role="status"></div>

            <p class="hint">
                Paste normally into Teams. Colours and tables depend on
                Teams support.
            </p>

            <p class="hint">
                Manual reporting only; no automatic SRT probing or DAZN spec
                validation. Checks stay in this page and clear on refresh.
                Only your theme preference is saved in this browser.
            </p>
        </section>
    </div>
</main>

<script>
    const $ = id => document.getElementById(id);
    const channels = $('channels');
    const template = $('channel-template');
    const report = $('report');

    let nextId = 1;
    let entries = [];
    let summaryEntries = [];
    let reportText = '';
    let reportHtml = '';

    // Clipboard colours target a light background, independently of theme.
    const colours = {
        'report-title': '#1A1A1C',
        good: '#107C10',
        warning: '#986F0B',
        error: '#C4314B',
        neutral: '#3E4344'
    };

    const symbols = {
        good: '✅',
        warning: '⚠️',
        error: '❌'
    };

    const sorter = new Intl.Collator(undefined, {
        numeric: true,
        sensitivity: 'base'
    });

    const singleLine = text => text.replace(/\s+/g, ' ').trim();

    function field(form, key) {
        return form.querySelector(`[data-field="${key}"]`);
    }

    function value(form, key) {
        return field(form, key).value.trim();
    }

    function checked(form, key) {
        return field(form, key).checked;
    }

    function marker(kind) {
        return $('status-markers').checked && symbols[kind]
            ? symbols[kind] + ' '
            : '';
    }

    function number(form) {
        return singleLine(value(form, 'channel')).replace(/^CH\s*/i, '');
    }

    function normalisedNumber(text) {
        return /^\d+$/.test(text)
            ? text.replace(/^0+(?=\d)/, '')
            : text;
    }

    function channelTitle(form) {
        return [
            value(form, 'datacentre'),
            value(form, 'region'),
            `CH${number(form) || '—'}`
        ].join(' ');
    }

    /* Theme */

    function updateThemeButton() {
        $('theme-toggle').textContent =
            document.documentElement.dataset.theme === 'light'
                ? 'Use DAZN dark theme'
                : 'Use light theme';
    }

    $('theme-toggle').addEventListener('click', () => {
        const theme = document.documentElement.dataset.theme === 'light'
            ? 'dark'
            : 'light';

        document.documentElement.dataset.theme = theme;

        try {
            localStorage.setItem('streamflow-theme', theme);
        } catch {}

        updateThemeButton();
    });

    updateThemeButton();

    /* Collect manual test data */

    function selectedErrors(form, priority) {
        return [...form.querySelectorAll(
            `.error-toggle[data-priority="${priority}"]:checked`
        )].map(toggle => {
            const details = singleLine(
                toggle.closest('.error-item')
                    .querySelector('.error-info').value
            );

            return toggle.dataset.label +
                (details ? ` (${details})` : '');
        });
    }

    function buildChannel(form) {
        const connected = checked(form, 'connected');
        field(form, 'test-fields').disabled = !connected;

        form.querySelectorAll('.error-toggle').forEach(toggle => {
            toggle.closest('.error-item')
                .querySelector('.error-detail').hidden = !toggle.checked;
        });

        const routed = value(form, 'decoder-routing') === 'routed';
        const clean = checked(form, 'decoder-clean');

        field(form, 'decoder-details').hidden = !routed;
        field(form, 'decoder-issues-wrapper').hidden = clean;

        const summary = {
            title: channelTitle(form),
            number: number(form),
            datacentre: value(form, 'datacentre'),
            region: value(form, 'region'),
            connected,
            p1: [],
            p2: [],
            pcr: false,
            mezz: false,
            bitrate: {
                text: 'Not provided',
                kind: 'neutral',
                filled: false
            },
            decoder: {
                text: '',
                kind: 'neutral',
                filled: false
            }
        };

        const lines = [{
            text: summary.title,
            kind: 'report-title',
            title: true
        }];

        function add(text, kind = 'neutral') {
            lines.push({
                text: `    - ${marker(kind)}${text}`,
                kind,
                title: false
            });
        }

        if (!connected) {
            add('No connection active', 'error');
            return { summary, lines };
        }

        for (const priority of ['P1', 'P2']) {
            const errors = selectedErrors(form, priority);
            summary[priority.toLowerCase()] = errors;

            add(
                errors.length
                    ? `${priority} Errors: ${errors.join('; ')}`
                    : `No ${priority} Errors`,
                errors.length
                    ? (priority === 'P1' ? 'error' : 'warning')
                    : 'good'
            );
        }

        summary.pcr = checked(form, 'pcr-video');
        summary.mezz = checked(form, 'pid-mezz');

        add(
            summary.pcr
                ? 'PCR on Video PID'
                : 'PCR on Video PID: Not confirmed',
            summary.pcr ? 'good' : 'warning'
        );

        add(
            summary.mezz
                ? 'PID Mezz Correct'
                : 'PID Mezz Correct: Not confirmed',
            summary.mezz ? 'good' : 'warning'
        );

        const input = field(form, 'bitrate');
        const bitrate = value(form, 'bitrate');
        const mode = value(form, 'rate-mode');
        const invalid = input.validity.badInput ||
            Boolean(bitrate && !input.validity.valid);

        summary.bitrate.filled = Boolean(bitrate || mode || invalid);

        if (invalid) {
            summary.bitrate.text = 'Invalid bitrate';
            summary.bitrate.kind = 'error';
            add('Bitrate: Invalid value', 'error');
        } else if (bitrate && mode) {
            summary.bitrate.text = `${mode} ${bitrate} Mbps`;
            add(`${mode} (${bitrate}mbps)`);
        } else if (bitrate) {
            summary.bitrate.text = `${bitrate} Mbps (mode not specified)`;
            summary.bitrate.kind = 'warning';
            add(`Bitrate: ${bitrate}mbps (mode not specified)`);
        } else if (mode) {
            summary.bitrate.text = `${mode} (bitrate not provided)`;
            summary.bitrate.kind = 'warning';
            add(summary.bitrate.text);
        } else {
            add('Bitrate: Not provided');
        }

        // Decoder is excluded from output unless routed.
        if (routed) {
            const decoderNumber = singleLine(value(form, 'decoder-number'))
                .replace(/^BAN\s+DEC\s*/i, '');

            const issues = field(form, 'decoder-issues').value;
            const description = clean
                ? 'Clean'
                : (issues.trim() ? issues : 'Not clean');

            summary.decoder = {
                text: `BAN DEC ${decoderNumber || '—'}: ${description}`,
                kind: clean ? 'good' : 'error',
                filled: true
            };

            add(summary.decoder.text, summary.decoder.kind);
        }

        return { summary, lines };
    }

    /* Sorting and optional columns */

    function compareEntries(a, b) {
        const x = a.summary;
        const y = b.summary;

        if (!x.number && y.number) return 1;
        if (x.number && !y.number) return -1;

        return sorter.compare(
            normalisedNumber(x.number),
            normalisedNumber(y.number)
        ) ||
            sorter.compare(x.datacentre, y.datacentre) ||
            sorter.compare(x.region, y.region);
    }

    function optionalColumns() {
        return {
            bitrate: summaryEntries.some(({ summary }) =>
                summary.connected && summary.bitrate.filled
            ),
            decoder: summaryEntries.some(({ summary }) =>
                summary.connected && summary.decoder.filled
            )
        };
    }

    function cell(text, kind = 'neutral', tooltip = '') {
        const td = document.createElement('td');
        td.textContent = text;
        td.className = kind;

        if (tooltip) td.title = tooltip;

        return td;
    }

    function errorCell(errors, kind) {
        return errors.length
            ? cell(
                `${errors.length} error${errors.length === 1 ? '' : 's'}`,
                kind,
                errors.join('\n')
            )
            : cell('None', 'good');
    }

    function renderMatrix() {
        const body = $('matrix-body');
        body.replaceChildren();

        const cols = optionalColumns();

        $('th-bitrate').hidden = !cols.bitrate;
        $('th-decoder').hidden = !cols.decoder;
        $('matrix-table').hidden = !summaryEntries.length;
        $('matrix-empty').hidden = Boolean(summaryEntries.length);

        $('matrix-count').textContent =
            `· ${summaryEntries.length} channel${summaryEntries.length === 1 ? '' : 's'}`;

        summaryEntries.forEach(({ card, summary: s }, index) => {
            const row = document.createElement('tr');

            if (
                index &&
                normalisedNumber(s.number) !==
                normalisedNumber(summaryEntries[index - 1].summary.number)
            ) {
                row.className = 'group-start';
            }

            const name = document.createElement('td');
            const button = document.createElement('button');

            button.type = 'button';
            button.className = 'matrix-link';
            button.textContent = s.title;

            button.addEventListener('click', () => {
                card.open = true;
                card.scrollIntoView({ behavior: 'smooth', block: 'start' });
                card.querySelector('summary').focus();
            });

            name.appendChild(button);
            row.appendChild(name);

            if (!s.connected) {
                const status = cell('No connection active', 'error');
                status.colSpan =
                    3 + Number(cols.bitrate) + Number(cols.decoder);

                row.appendChild(status);
            } else {
                const pids = document.createElement('td');

                [['PCR', s.pcr], ['Mezz', s.mezz]].forEach(([label, ok]) => {
                    const flag = document.createElement('span');
                    flag.className = `pid-flag ${ok ? 'good' : 'warning'}`;
                    flag.textContent = `${label} ${ok ? '✓' : '?'}`;
                    flag.title = ok ? 'Confirmed' : 'Not confirmed';
                    pids.appendChild(flag);
                });

                row.append(
                    errorCell(s.p1, 'error'),
                    errorCell(s.p2, 'warning'),
                    pids
                );

                if (cols.bitrate) {
                    row.appendChild(cell(
                        s.bitrate.filled ? s.bitrate.text : '—',
                        s.bitrate.filled ? s.bitrate.kind : 'neutral'
                    ));
                }

                if (cols.decoder) {
                    const decoder = cell(
                        s.decoder.filled ? s.decoder.text : '—',
                        s.decoder.filled ? s.decoder.kind : 'neutral'
                    );

                    decoder.classList.add('decoder-cell');
                    row.appendChild(decoder);
                }
            }

            body.appendChild(row);
        });
    }

    /* Rich-text builders: user input is inserted as text, never HTML. */

    function htmlDocument(element) {
        return '<!doctype html><html><head><meta charset="utf-8"></head>' +
            '<body>' + element.outerHTML + '</body></html>';
    }

    function richSpan(text, kind) {
        const span = document.createElement('span');
        span.style.color = colours[kind];
        span.textContent = text;
        return span;
    }

    function buildReportHtml() {
        const wrapper = document.createElement('div');
        wrapper.style.fontFamily = 'Consolas, monospace';
        wrapper.style.fontSize = '14px';
        wrapper.style.lineHeight = '1.6';

        entries.forEach(({ lines }, index) => {
            if (index) wrapper.appendChild(document.createElement('br'));

            lines.forEach(line => {
                const div = document.createElement('div');
                div.style.whiteSpace = 'pre-wrap';
                div.style.color = colours[line.kind];

                if (line.title) div.style.fontWeight = '700';

                div.textContent = line.title
                    ? line.text
                    : '\u00a0\u00a0\u00a0\u00a0' + line.text.slice(4);

                wrapper.appendChild(div);
            });
        });

        return htmlDocument(wrapper);
    }

    /* Copyable summary table */

    function summaryCells(s, cols) {
        let cells;

        if (!s.connected) {
            cells = [
                [s.title, 'report-title'],
                ['No connection active', 'error'],
                ['—', 'neutral'],
                ['—', 'neutral']
            ];
        } else {
            cells = [
                [s.title, 'report-title'],
                [
                    s.p1.length ? s.p1.join('; ') : 'None',
                    s.p1.length ? 'error' : 'good'
                ],
                [
                    s.p2.length ? s.p2.join('; ') : 'None',
                    s.p2.length ? 'warning' : 'good'
                ],
                [
                    `PCR ${s.pcr ? '✓' : '?'} / Mezz ${s.mezz ? '✓' : '?'}`,
                    s.pcr && s.mezz ? 'good' : 'warning'
                ]
            ];
        }

        for (const key of ['bitrate', 'decoder']) {
            if (!cols[key]) continue;

            cells.push(
                s.connected && s[key].filled
                    ? [s[key].text, s[key].kind]
                    : ['—', 'neutral']
            );
        }

        return cells;
    }

    function buildSummaryClipboard() {
        const cols = optionalColumns();
        const headers = ['Channel', 'P1', 'P2', 'PIDs'];

        if (cols.bitrate) headers.push('Bitrate');
        if (cols.decoder) headers.push('Decoder');

        const table = document.createElement('table');
        table.style.borderCollapse = 'collapse';
        table.style.fontFamily = 'Arial, sans-serif';
        table.style.fontSize = '13px';

        const textRows = [headers.join('\t')];

        function appendRow(values, heading = false, groupStart = false) {
            const tr = document.createElement('tr');

            values.forEach(([text, kind], column) => {
                const td = document.createElement(heading ? 'th' : 'td');

                td.style.cssText =
                    'border:1px solid #868A8C;padding:8px 10px;' +
                    'text-align:left;vertical-align:top;';

                td.style.color = colours[kind];
                td.style.whiteSpace = column === 0 ? 'nowrap' : 'pre-wrap';

                if (heading) {
                    td.style.backgroundColor = '#FFFA00';
                    td.style.color = '#1A1A1C';
                }

                if (groupStart) td.style.borderTop = '2px solid #3E4344';

                const displayed = heading || column === 0
                    ? text
                    : marker(kind) + text;

                td.textContent = column === 0
                    ? displayed.replace(/ /g, '\u00a0')
                    : displayed;

                tr.appendChild(td);
            });

            table.appendChild(tr);
        }

        appendRow(headers.map(header => [header, 'report-title']), true);

        summaryEntries.forEach(({ summary: s }, index) => {
            const cells = summaryCells(s, cols);

            const newGroup = index > 0 &&
                normalisedNumber(s.number) !==
                normalisedNumber(summaryEntries[index - 1].summary.number);

            appendRow(cells, false, newGroup);

            textRows.push(cells.map(([text, kind], column) =>
                singleLine(column === 0 ? text : marker(kind) + text)
            ).join('\t'));
        });

        return {
            text: textRows.join('\n'),
            html: htmlDocument(table)
        };
    }

    /* Grouped overview for matching channel numbers */

    function duplicateGroups() {
        const groups = new Map();

        summaryEntries.forEach(entry => {
            const key = normalisedNumber(entry.summary.number);

            if (!key) return;

            if (!groups.has(key)) groups.set(key, []);
            groups.get(key).push(entry);
        });

        return [...groups.entries()].filter(([, items]) => items.length > 1);
    }

    function compactParts(s) {
        if (!s.connected) return [['No connection active', 'error']];

        const parts = [
            [
                s.p1.length ? `P1: ${s.p1.join('; ')}` : 'No P1 errors',
                s.p1.length ? 'error' : 'good'
            ],
            [
                s.p2.length ? `P2: ${s.p2.join('; ')}` : 'No P2 errors',
                s.p2.length ? 'warning' : 'good'
            ],
            [
                s.pcr ? 'PCR on video ✓' : 'PCR on video not confirmed',
                s.pcr ? 'good' : 'warning'
            ],
            [
                s.mezz ? 'Mezz ✓' : 'Mezz not confirmed',
                s.mezz ? 'good' : 'warning'
            ]
        ];

        if (s.bitrate.filled) {
            parts.push([s.bitrate.text, s.bitrate.kind]);
        }

        if (s.decoder.filled) {
            parts.push([singleLine(s.decoder.text), s.decoder.kind]);
        }

        return parts;
    }

    function buildGroupedClipboard() {
        const wrapper = document.createElement('div');
        wrapper.style.fontFamily = 'Arial, sans-serif';
        wrapper.style.fontSize = '14px';
        wrapper.style.lineHeight = '1.6';

        const textGroups = [];

        duplicateGroups().forEach(([channelNumber, items], index) => {
            if (index) wrapper.appendChild(document.createElement('br'));

            const heading = document.createElement('div');
            heading.style.fontWeight = '700';
            heading.style.color = colours['report-title'];
            heading.textContent = `CH${channelNumber}`;

            wrapper.appendChild(heading);

            const textLines = [`CH${channelNumber}`];

            items.forEach(({ summary: s }) => {
                const label = `${s.datacentre} ${s.region}: `;
                const parts = compactParts(s);
                const div = document.createElement('div');

                const labelSpan = richSpan(label, 'report-title');
                labelSpan.style.fontWeight = '700';
                labelSpan.style.whiteSpace = 'nowrap';
                div.appendChild(labelSpan);

                parts.forEach(([text, kind], partIndex) => {
                    if (partIndex) {
                        div.appendChild(richSpan(' · ', 'neutral'));
                    }

                    div.appendChild(richSpan(marker(kind) + text, kind));
                });

                wrapper.appendChild(div);

                textLines.push(
                    label + parts.map(([text, kind]) =>
                        marker(kind) + text
                    ).join(' · ')
                );
            });

            textGroups.push(textLines.join('\n'));
        });

        return {
            text: textGroups.join('\n\n'),
            html: htmlDocument(wrapper)
        };
    }

    /* Live report */

    function updateReport() {
        entries = [...channels.querySelectorAll('.channel-card')].map(card => {
            const result = buildChannel(card.querySelector('form'));

            card.querySelector('.channel-title').textContent =
                result.summary.title +
                (result.summary.connected ? '' : ' · Disconnected');

            card.querySelector('.remove-channel').setAttribute(
                'aria-label',
                `Remove ${result.summary.title}`
            );

            return { card, ...result };
        });

        report.replaceChildren();

        entries.forEach(({ lines }, index) => {
            if (index) report.appendChild(document.createTextNode('\n\n'));

            lines.forEach((line, lineIndex) => {
                const span = document.createElement('span');
                span.className = line.kind;
                span.textContent = line.text;
                report.appendChild(span);

                if (lineIndex < lines.length - 1) {
                    report.appendChild(document.createTextNode('\n'));
                }
            });
        });

        reportText = entries.map(entry =>
            entry.lines.map(line => line.text).join('\n')
        ).join('\n\n');

        reportHtml = buildReportHtml();

        if (!entries.length) {
            report.textContent = 'Add a channel to start.';
        }

        summaryEntries = [...entries].sort(compareEntries);
        renderMatrix();

        $('channel-count').textContent =
            `${entries.length} channel${entries.length === 1 ? '' : 's'}`;

        ['copy-rich', 'copy-plain', 'copy-summary'].forEach(id => {
            $(id).disabled = !entries.length;
        });

        const hasGroups = duplicateGroups().length > 0;

        $('copy-grouped').disabled = !hasGroups;
        $('copy-grouped').title = hasGroups
            ? 'Copy matching channel numbers as compact Teams blocks'
            : 'Add two entries with the same channel number to enable';

        $('copy-status').textContent = '';
        $('summary-status').textContent = '';
    }

    function addChannel() {
        const fragment = template.content.cloneNode(true);
        const form = fragment.querySelector('form');
        const idMap = new Map();
        const id = nextId++;

        fragment.querySelectorAll('[id]').forEach(element => {
            const original = element.id;
            element.dataset.field = original;
            element.id = `channel-${id}-${original}`;
            idMap.set(original, element.id);
        });

        fragment.querySelectorAll('[for],[aria-controls],[aria-labelledby]')
            .forEach(element => {
                ['for', 'aria-controls', 'aria-labelledby'].forEach(attribute => {
                    if (!element.hasAttribute(attribute)) return;

                    element.setAttribute(
                        attribute,
                        element.getAttribute(attribute).split(/\s+/)
                            .map(ref => idMap.get(ref) || ref)
                            .join(' ')
                    );
                });
            });

        const card = document.createElement('details');
        card.className = 'channel-card';
        card.open = true;

        const summary = document.createElement('summary');
        const title = document.createElement('span');
        title.className = 'channel-title';

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'remove-channel';
        remove.textContent = 'Remove';

        remove.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();

            if (!confirm(`Remove ${channelTitle(form)}?`)) return;

            card.remove();
            updateReport();
            $('add-channel').focus();
        });

        summary.append(title, remove);

        const content = document.createElement('div');
        content.className = 'channel-content';
        content.appendChild(fragment);

        card.append(summary, content);
        channels.appendChild(card);

        form.addEventListener('submit', event => event.preventDefault());
        form.addEventListener('input', updateReport);
        form.addEventListener('change', updateReport);

        updateReport();
        field(form, 'channel').focus();
    }

    /* Clipboard helpers */

    async function copyContent({
        text, html, status, rich, fallbackElement
    }) {
        if (rich) {
            try {
                if (
                    !window.isSecureContext ||
                    !navigator.clipboard?.write ||
                    !window.ClipboardItem
                ) {
                    throw new Error('Rich clipboard unavailable');
                }

                await navigator.clipboard.write([
                    new ClipboardItem({
                        'text/plain': new Blob([text], { type: 'text/plain' }),
                        'text/html': new Blob([html], { type: 'text/html' })
                    })
                ]);

                status.textContent =
                    'Copied with formatting. Paste normally into Teams.';
                return;
            } catch {
                // Attempt plain-text copy instead.
            }
        }

        try {
            if (!navigator.clipboard?.writeText) {
                throw new Error('Clipboard unavailable');
            }

            await navigator.clipboard.writeText(text);

            status.textContent = rich
                ? 'Copied as plain text; rich copy was unavailable.'
                : 'Plain text copied.';
        } catch {
            let target = fallbackElement;

            if (!target) {
                target = document.createElement('textarea');
                target.value = text;
                target.readOnly = true;
                target.rows = 8;
                target.setAttribute('aria-label', 'Report for manual copying');

                status.replaceChildren(target);
                target.focus();
                target.select();

                const note = document.createElement('div');
                note.textContent = 'Press Ctrl+C or Cmd+C to copy.';
                status.appendChild(note);
                return;
            }

            const selection = window.getSelection();

            if (selection) {
                const range = document.createRange();
                range.selectNodeContents(target);
                selection.removeAllRanges();
                selection.addRange(range);
            }

            status.textContent =
                'Selected. Press Ctrl+C or Cmd+C to copy.';
        }
    }

    $('copy-rich').addEventListener('click', () => copyContent({
        text: reportText,
        html: reportHtml,
        rich: true,
        status: $('copy-status'),
        fallbackElement: report
    }));

    $('copy-plain').addEventListener('click', () => copyContent({
        text: reportText,
        html: reportHtml,
        rich: false,
        status: $('copy-status'),
        fallbackElement: report
    }));

    $('copy-summary').addEventListener('click', () => copyContent({
        ...buildSummaryClipboard(),
        rich: true,
        status: $('summary-status'),
        fallbackElement: $('matrix-table')
    }));

    $('copy-grouped').addEventListener('click', () => copyContent({
        ...buildGroupedClipboard(),
        rich: true,
        status: $('summary-status')
    }));

    $('status-markers').addEventListener('change', updateReport);
    $('add-channel').addEventListener('click', addChannel);

    addChannel();
</script>
</body>
</html>
