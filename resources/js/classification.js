import { all, currentRules, data, date, empty, history, html, message, one, read, recommendations, ruleText, table, tag, textCell, toast, uuid, write, conditionFields } from './preview';

const session = () => sessionStorage;
const getDraft = () => read('draft', {}, session());
const diseaseByName = name => data.diseases.find(disease => disease.name === name);

export function setupClassification(screen) {
    if (screen === 'pick-disease') setupPicker();
    if (screen === 'garden-form') setupGarden();
    if (screen === 'result') setupResult();
}

function setupPicker() {
    const form = one('[data-pick-form]');
    const previous = getDraft();
    one('[data-disease-options]').innerHTML = data.diseases.map(disease =>
        '<label class="panel disease-option"><img src="' + html(disease.image) + '" alt="Contoh gejala ' + html(disease.name)
        + '"><span class="disease-choice"><input type="radio" name="a7" value="' + html(disease.name) + '" required'
        + (disease.name === previous.a7 ? ' checked' : '') + '><span><strong>' + html(disease.name)
        + '</strong><small>' + html(disease.description) + '</small></span></span></label>',
    ).join('');
    form.onsubmit = event => {
        event.preventDefault();
        const a7 = new FormData(form).get('a7');
        if (write('draft', {...previous, a7}, session())) location.assign(form.dataset.next);
    };
}

function setupGarden() {
    const form = one('[data-garden-form]');
    const previous = getDraft();
    if (!diseaseByName(previous.a7)) {
        location.replace(form.dataset.back);
        return;
    }
    one('[data-selected-disease]').textContent = previous.a7;
    one('[data-field-grid]', form).innerHTML = conditionFields(data.attributes.slice(0, 6), previous);
    form.addEventListener('input', () => {
        write('draft', {...Object.fromEntries(new FormData(form)), a7: previous.a7}, session());
        message(one('[data-garden-error]'), '');
    });
    form.onsubmit = event => {
        event.preventDefault();
        const draft = {...Object.fromEntries(new FormData(form)), a7: previous.a7};
        const rule = currentRules().find(item => !item.speed || item.speed === draft.a6);
        if (!rule) {
            message(one('[data-garden-error]'), 'Model demo belum tersedia. Minta Admin membangun pohon sebelum mencoba klasifikasi.', true);
            return;
        }
        const actions = recommendations().filter(item => item.a7 === draft.a7 && item.kelas === rule.kelas).map(item => item.action);
        const result = {id: uuid(), input: draft, a7: draft.a7, kelas: rule.kelas, rule: ruleText(rule), actions};
        if (write('draft', draft, session()) && write('result', result, session())) location.assign(form.dataset.next);
    };
}

function setupResult() {
    const result = read('result', null, session());
    const panel = one('[data-result]');
    const button = one('[data-save-result]');
    if (!result) {
        panel.innerHTML = '<div class="panel">' + empty('Belum ada hasil. Isi kondisi kebun untuk memulai.') + '</div>';
        button.hidden = true;
        return;
    }
    panel.innerHTML = resultMarkup(result);
    const existing = history().find(row => row.id === result.id);
    if (existing) showSaved(button);
    button.onclick = () => {
        if (button.dataset.saved) {
            location.assign(button.dataset.history);
            return;
        }
        const entries = read('history', []);
        if (!entries.some(entry => entry.id === result.id)) {
            const current = {...result, owner: 'pengguna', user: 'Pengguna Demo', created: new Date().toISOString()};
            if (!write('history', [current, ...entries])) return;
        }
        showSaved(button);
        toast('Hasil berhasil disimpan ke riwayat.');
    };
}

function showSaved(button) {
    button.dataset.saved = 'true';
    button.textContent = 'Lihat riwayat';
}

function descriptionList(items) {
    return '<dl class="detail-list">' + items.map(([label, value]) =>
        '<div><dt>' + html(label) + '</dt><dd>' + html(value) + '</dd></div>',
    ).join('') + '</dl>';
}

function resultMarkup(result) {
    const disease = diseaseByName(result.a7);
    const priority = data.priorities[result.kelas];
    const actions = result.actions.length ? '<ul class="action-list">' + result.actions.map(action => '<li>' + html(action) + '</li>').join('') + '</ul>' : '<p>Belum ada tindakan demo yang dicatat.</p>';
    return '<section class="priority-summary priority-' + html(result.kelas.toLowerCase()) + '"><div><span>Hasil ilustrasi</span><h2>Prioritas '
        + html(result.kelas) + '</h2><p>' + html(priority.description) + '</p></div><strong>' + html(priority.action) + '</strong></section>'
        + '<div class="split-grid result-grid"><section class="panel padded"><h2>Kondisi kebun</h2>'
        + descriptionList([...data.attributes.map(attribute => [attribute.name, result.input[attribute.id] + (attribute.id === 'a4' ? ' batang' : '')]),
            ...(result.created ? [['Disimpan', date(result.created)], ['Pengguna', result.user]] : [])])
        + '</section><section class="panel padded"><div class="result-disease"><img src="' + html(disease.image)
        + '" alt="Contoh gejala ' + html(disease.name) + '"><div><h2>' + html(disease.name) + '</h2><p>' + html(disease.description)
        + '</p></div></div><h3>Aturan yang digunakan</h3><p class="rule-callout">' + html(result.rule)
        + '</p><h3>Tindakan berdasarkan prioritas</h3>' + actions
        + '<p class="muted text-sm">Contoh tindakan untuk demo. Rekomendasi penelitian menunggu validasi pakar.</p></section></div>';
}

export function setupHistory(userRole) {
    const entries = history();
    all('[data-history-table]').forEach(container => {
        const limit = Number(container.dataset.limit) || entries.length;
        const report = container.hasAttribute('data-report-table');
        const detailUrl = container.dataset.detailUrl;
        const compact = container.hasAttribute('data-limit');
        const columns = [
            ['Penyakit', textCell('a7')],
            ...(userRole === 'admin' && !compact ? [['Pengguna', textCell('user')]] : []),
            ['Tanggal', row => html(date(row.created))],
            ['Prioritas', row => tag(row.kelas)],
            ...(userRole === 'admin' && !compact ? [['Aturan', textCell('rule')]] : []),
            ...(report ? [['Tindakan', row => html(row.actions.join(', ') || '—')]] : []),
            ...(detailUrl ? [['Aksi', row => '<a class="text-link" href="' + html(detailUrl) + '?id=' + encodeURIComponent(row.id) + '">Detail</a>']] : []),
        ];
        container.innerHTML = table(columns, entries.slice(0, limit),
            report ? 'Belum ada riwayat yang dapat dicetak.' : 'Belum ada hasil klasifikasi yang disimpan.');
    });
    const detail = one('[data-history-detail]');
    if (detail) {
        const id = new URLSearchParams(location.search).get('id');
        const entry = entries.find(row => row.id === id);
        detail.innerHTML = entry ? resultMarkup(entry) : '<div class="panel">' + empty('Hasil tidak tersedia untuk akun ini.') + '</div>';
    }
    const print = one('[data-print]');
    if (print) {
        print.disabled = !entries.length;
        print.onclick = () => window.print();
    }
}
