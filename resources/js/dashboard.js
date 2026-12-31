// Grafik interaktif di dashboard admin. Datanya disiapkan App\Support\DashboardCharts.

const el = (className, text) => {
    const node = document.createElement('div');
    node.className = className;
    if (text !== undefined) {
        node.textContent = text;
    }
    return node;
};

// Batas atas sumbu: tiga jarak yang sama dengan angka bulat, minimal 3.
const axisStep = (highest) => {
    for (let scale = 1; ; scale *= 10) {
        const step = [1, 2, 5].map((n) => n * scale).find((n) => n * 3 >= highest);
        if (step) {
            return step;
        }
    }
};

const visitsChart = (root) => {
    const data = JSON.parse(root.querySelector('script[type="application/json"]').textContent);
    const plot = root.querySelector('[data-plot]');
    const buttons = root.querySelectorAll('[data-period]');

    const draw = (period) => {
        const rows = data[period];
        const step = axisStep(Math.max(...rows.map((row) => row.completed + row.cancelled)));
        const max = step * 3;

        buttons.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.period === period)));
        ['completed', 'cancelled'].forEach((key) => {
            root.querySelector(`[data-total="${key}"]`).textContent = rows.reduce((sum, row) => sum + row[key], 0);
        });

        // Lebih dari 7 batang memakai ukuran rapat.
        plot.classList.toggle('is-year', rows.length > 7);
        plot.replaceChildren();
        for (let i = 0; i <= 3; i += 1) {
            const line = el('pulih-visit-line');
            line.style.setProperty('--at', i / 3);
            line.append(el('', step * i));
            plot.append(line);
        }

        const columns = el('pulih-visit-columns');
        rows.forEach((row, index) => {
            const total = row.completed + row.cancelled;
            const column = document.createElement('button');
            column.type = 'button';
            column.className = 'pulih-visit-column';
            column.classList.toggle('is-late', index >= Math.floor(rows.length / 2));
            column.setAttribute('aria-label', `${row.title}: ${row.completed} selesai, ${row.cancelled} dibatalkan`);

            const stack = el('pulih-visit-stack');
            stack.append(el('pulih-visit-value', total));
            ['cancelled', 'completed'].forEach((key) => {
                if (row[key] > 0) {
                    const bar = el(`pulih-visit-bar is-${key}`);
                    bar.style.setProperty('--size', row[key] / max);
                    stack.append(bar);
                }
            });

            const tip = el('pulih-visit-tip');
            tip.append(el('fw-bold', row.title));
            if (total === 0) {
                tip.append(el('', 'Tidak ada kontrol'));
            } else {
                [['completed', 'selesai'], ['cancelled', 'dibatalkan']].forEach(([key, label]) => {
                    const line = el('pulih-visit-tip-row', `${row[key]} ${label}`);
                    const mark = document.createElement('i');
                    mark.className = `is-${key}`;
                    line.prepend(mark);
                    tip.append(line);
                });
            }

            column.append(stack, el('pulih-visit-label', row.label), tip);
            columns.append(column);
        });
        plot.append(columns);

        // Batang tumbuh dari nol setiap kali periode diganti.
        requestAnimationFrame(() => requestAnimationFrame(() => columns.classList.add('is-ready')));
    };

    buttons.forEach((button) => button.addEventListener('click', () => draw(button.dataset.period)));
    // Mulai dari periode terpendek (minimal seminggu) yang ada isinya.
    draw(['week', 'month', 'year', 'all'].find((period) => data[period].some((row) => row.completed + row.cancelled > 0)) ?? 'week');
};

const densityMap = (root) => {
    const readout = root.querySelector('[data-readout]');
    const [title, amount] = readout.children;
    const initial = [title.textContent, amount.textContent];
    const show = (texts) => {
        [title.textContent, amount.textContent] = texts;
    };

    root.querySelectorAll('button[data-title]').forEach((cell) => {
        const select = () => show([cell.dataset.title, cell.dataset.amount]);
        cell.addEventListener('mouseenter', select);
        cell.addEventListener('focus', select);
        cell.addEventListener('click', select);
        cell.addEventListener('blur', () => show(initial));
    });
    root.querySelector('.pulih-density').addEventListener('mouseleave', () => show(initial));
};

const reminderDonut = (root) => {
    const center = root.querySelector('[data-center]');
    const [value, label] = center.children;
    const highlight = (link) => {
        value.textContent = link ? link.dataset.value : center.dataset.defaultValue;
        label.textContent = link ? link.dataset.label : center.dataset.defaultLabel;
        root.querySelectorAll('circle[data-part]').forEach((part) => {
            part.classList.toggle('is-dim', Boolean(link) && part.dataset.part !== link.dataset.part);
        });
    };

    root.querySelectorAll('a[data-part]').forEach((link) => {
        ['mouseenter', 'focus'].forEach((name) => link.addEventListener(name, () => highlight(link)));
        ['mouseleave', 'blur'].forEach((name) => link.addEventListener(name, () => highlight(null)));
    });
    root.querySelectorAll('circle[data-part]').forEach((part) => {
        part.addEventListener('mouseenter', () => highlight(root.querySelector(`a[data-part="${part.dataset.part}"]`)));
        part.addEventListener('mouseleave', () => highlight(null));
    });
};

export const initDashboard = () => {
    document.querySelectorAll('[data-pulih-visits]').forEach(visitsChart);
    document.querySelectorAll('[data-pulih-density]').forEach(densityMap);
    document.querySelectorAll('[data-pulih-donut]').forEach(reminderDonut);
};
