// js/report.js — client-side behavior for the sales report
document.addEventListener('DOMContentLoaded', () => {
    // 1. Draw a bar chart for every element with data-chart="[...]"
    document.querySelectorAll('[data-chart]').forEach(drawBarChart);

    // 2. Click a column header to sort that table
    document.querySelectorAll('table.sortable').forEach(makeSortable);

    // 3. "Print / Save as PDF" opens the browser's print dialog
    document.querySelectorAll('[data-print]').forEach(btn =>
        btn.addEventListener('click', () => window.print())
    );
});

/** Builds a horizontal SVG bar chart from JSON rows: [{label, value}, ...] */
function drawBarChart(el) {
    const rows = JSON.parse(el.dataset.chart || '[]');
    if (!rows.length) {
        el.textContent = 'No data for this period.';
        el.classList.add('muted');
        return;
    }

    const isMoney = el.dataset.format === 'money';
    const fmt = v => isMoney ? '$' + v.toFixed(2) : String(v);
    const max = Math.max(...rows.map(r => r.value)) || 1;

    const barH = 24, gap = 8, labelW = 150, valueW = 90, width = 700;
    const plotW = width - labelW - valueW;
    const height = rows.length * (barH + gap);
    const NS = 'http://www.w3.org/2000/svg';

    const svg = document.createElementNS(NS, 'svg');
    svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
    svg.setAttribute('role', 'img');
    svg.setAttribute('aria-label', el.dataset.title || 'Bar chart');
    svg.classList.add('bar-chart');

    rows.forEach((row, i) => {
        const y = i * (barH + gap);
        const w = Math.max(2, (row.value / max) * plotW);

        const label = document.createElementNS(NS, 'text');
        label.setAttribute('x', labelW - 10);
        label.setAttribute('y', y + barH / 2);
        label.setAttribute('text-anchor', 'end');
        label.setAttribute('dominant-baseline', 'middle');
        label.textContent = row.label.length > 20 ? row.label.slice(0, 19) + '…' : row.label;

        const bar = document.createElementNS(NS, 'rect');
        bar.setAttribute('x', labelW);
        bar.setAttribute('y', y);
        bar.setAttribute('width', w);
        bar.setAttribute('height', barH);
        bar.setAttribute('rx', 4);

        const value = document.createElementNS(NS, 'text');
        value.setAttribute('x', labelW + w + 8);
        value.setAttribute('y', y + barH / 2);
        value.setAttribute('dominant-baseline', 'middle');
        value.classList.add('bar-value');
        value.textContent = fmt(row.value);

        // Hover tooltip
        const tip = document.createElementNS(NS, 'title');
        tip.textContent = `${row.label}: ${fmt(row.value)}`;
        bar.appendChild(tip);

        svg.append(label, bar, value);
    });

    el.appendChild(svg);
}

/** Makes table columns sortable by clicking their headers (numbers sort numerically). */
function makeSortable(table) {
    const tbody = table.tBodies[0];
    const headers = table.tHead.rows[0].cells;

    Array.from(headers).forEach((th, col) => {
        let ascending = true;
        th.classList.add('sortable-th');
        th.title = 'Click to sort';

        th.addEventListener('click', () => {
            const rows = Array.from(tbody.rows).filter(r => r.cells.length > 1);
            rows.sort((a, b) => {
                const x = cellValue(a.cells[col]);
                const y = cellValue(b.cells[col]);
                const diff = (typeof x === 'number' && typeof y === 'number')
                    ? x - y
                    : String(x).localeCompare(String(y));
                return ascending ? diff : -diff;
            });
            rows.forEach(r => tbody.appendChild(r));

            Array.from(headers).forEach(h => h.removeAttribute('aria-sort'));
            th.setAttribute('aria-sort', ascending ? 'ascending' : 'descending');
            ascending = !ascending;
        });
    });
}

/** Uses the cell's data-value if present (numbers/dates), otherwise its text. */
function cellValue(td) {
    const raw = td.dataset.value !== undefined ? td.dataset.value : td.textContent.trim();
    const num = Number(raw);
    return raw !== '' && !Number.isNaN(num) ? num : raw;
}
