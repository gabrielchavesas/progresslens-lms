// SPDX-License-Identifier: GPL-3.0-or-later
define([], function() {
    const init = () => {
        const form = document.querySelector('#pl-form');
        if (!form || form.dataset.ready) return;
        form.dataset.ready = '1';
        const root = form.closest('.plens');
        const rows = [...root.querySelectorAll('.pl-row')];
        const buttons = [...root.querySelectorAll('[data-status]')];
        const picker = root.querySelector('.pl-picker');
        const download = root.querySelector('.pl-download');
        const {q, status} = form.elements;
        const size = 6;
        const pages = root.querySelector('.pl-pages');
        const range = root.querySelector('#pl-range');
        const prev = root.querySelector('#pl-prev');
        const next = root.querySelector('#pl-next');
        const reset = root.querySelector('.pl-reset');
        let matches = [];
        let page = 0;
        const now = root.querySelector('.pl-axis-now');
        root.querySelectorAll('.pl-bar').forEach((bar, i) => {
            bar.style.setProperty('--i', i);
            bar.addEventListener('pointerenter', () => { now.textContent = bar.dataset.label; });
            bar.addEventListener('pointerleave', () => { now.textContent = now.dataset.idle; });
        });
        root.querySelectorAll('.pl-criteria li').forEach((item, i) => {
            const met = rows.filter(row => row.querySelectorAll('.pl-detail li')[i]
                ?.querySelector('.pl-done')).length;
            item.querySelector('b').textContent = met;
            requestAnimationFrame(() => item.querySelector('i').style.setProperty('--p',
                (100 * met / Math.max(1, rows.length)) + '%'));
        });
        function show(index) {
            page = index;
            const start = page * size;
            const visible = new Set(matches.slice(start, start + size));
            rows.forEach(row => {
                row.hidden = !visible.has(row);
                if (row.hidden) row.open = false;
            });
            pages.hidden = matches.length <= size;
            range.textContent = (start + 1) + '–' + Math.min(start + size, matches.length) +
                ' ' + range.dataset.of + ' ' + matches.length;
            prev.disabled = !page;
            next.disabled = start + size >= matches.length;
        }
        function update(state) {
            status.value = state;
            picker.value = state;
            const term = q.value.trim().toLowerCase();
            buttons.forEach(b => b.setAttribute('aria-pressed', String(b.dataset.status === state)));
            matches = rows.filter(row => {
                const relevant = state === 'all' || row.dataset.state === state ||
                    (state === 'pending' && row.dataset.state !== 'complete');
                return relevant && row.querySelector('strong').textContent.toLowerCase().includes(term);
            });
            root.querySelector('#pl-count').textContent = matches.length;
            root.querySelector('#pl-empty').hidden = matches.length > 0;
            reset.disabled = !q.value && state === 'all';
            if (download) {
                download.disabled = !matches.length;
                root.querySelector('#pl-export-count').textContent = '(' + matches.length + ')';
            }
            show(0);
        }
        picker.addEventListener('change', () => update(picker.value));
        buttons.forEach(b => b.addEventListener('click', () => {
            update(status.value === b.dataset.status ? 'all' : b.dataset.status);
        }));
        [prev, next].forEach(b => b.addEventListener('click', () => {
            show(page + (b === next ? 1 : -1));
            root.querySelector('#pl-list-title').focus();
        }));
        q.addEventListener('input', () => update(status.value));
        q.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
        reset.addEventListener('click', () => {
            q.value = '';
            update('all');
            q.focus();
        });
        form.addEventListener('submit', event => {
            if (!download || event.submitter !== download) {
                event.preventDefault();
                return;
            }
            if (!form.dataset.demo) return;
            event.preventDefault();
            const table = [['Aluno', 'Situação', 'Critérios cumpridos', 'Próxima ação', 'Critérios em aberto']];
            for (const row of matches) {
                table.push(['strong', '.pl-badge', '.pl-ratio', '.pl-action'].map(s => row.querySelector(s).textContent.trim())
                    .concat([...row.querySelectorAll('.pl-open span')].map(el => el.textContent).join(' | ')));
            }
            const csv = table.map(line => line.map(v => '"' + v.replaceAll('"', '""') + '"').join(';')).join('\r\n');
            const link = document.createElement('a');
            link.href = URL.createObjectURL(new Blob(['\uFEFF', csv], {type: 'text/csv;charset=utf-8'}));
            link.download = 'progresslens-demo.csv';
            link.click();
            setTimeout(() => URL.revokeObjectURL(link.href), 1000);
        });
        update('all');
    };
    return {init};
});
