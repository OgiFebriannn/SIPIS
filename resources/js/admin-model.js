import { collection, currentRules, date, empty, html, message, model, one, ruleText, table, tag, textCell, toast, write } from './preview';

const stats = [
    ['A1', '0,5442', '1,5774', '0,3450'],
    ['A2', '0,2585', '1,5774', '0,1639'],
    ['A3', '0,2117', '1,5306', '0,1383'],
    ['A4 (≤ 16,5)', '0,2585', '0,8631', '0,2995'],
    ['A5', '0,4085', '1,5306', '0,2669'],
    ['A6', '1,0410', '1,5567', '0,6687'],
    ['A7', '0,1157', '1,5774', '0,0733'],
];
const variants = [
    {name: 'Pohon penuh', folds: [100, 100, 100, 100, 100, 100, 100, 50, 100, 100], confusion: [[4, 1, 0], [0, 4, 0], [0, 0, 5]], nodes: 7},
    {name: 'Setelah pruning', folds: [100, 100, 100, 100, 100, 100, 50, 50, 100, 100], confusion: [[4, 1, 0], [0, 4, 0], [0, 1, 4]], nodes: 4},
];
const classes = ['Tinggi', 'Sedang', 'Rendah'];
const average = values => values.reduce((sum, value) => sum + value, 0) / values.length;
const number = value => value.toLocaleString('id-ID', {maximumFractionDigits: 2});
const pct = value => number(value) + '%';

export function setupModel(screen) {
    if (screen === 'tree') setupTree();
    if (screen === 'rules') setupRules();
    if (screen === 'evaluation') setupEvaluation();
}

function setupTree() {
    const container = one('[data-tree-content]');
    const feedback = one('[data-model-message]');
    const button = one('[data-build]');

    function render() {
        const example = model();
        if (example.settings === 'empty') {
            container.innerHTML = '<section class="panel">' + empty('Pohon belum tersedia. Pilih Bangun pohon untuk memuat contoh.') + '</section>';
            return;
        }
        const rules = currentRules(example);
        const graphic = example.settings === 'single'
            ? '<div class="tree-node">' + tag(example.kelas) + '</div><p class="muted text-center">Semua kasus contoh berada dalam satu kelas.</p>'
            : '<div class="tree-node tree-root"><small>A6</small><strong>Kecepatan penyebaran</strong></div><ul class="tree-branches">'
                + rules.map(item => '<li><span>' + html(item.speed) + '</span>' + tag(item.kelas) + '</li>').join('') + '</ul>';
        const trainingSize = collection('training').length;
        const metrics = stats.map(([atribut, gain, split, ratio]) => ({atribut, entropy: '1,5774', gain, split, ratio}));
        container.innerHTML = '<section class="panel padded"><div class="section-header"><div><h2>Pohon keputusan</h2><p class="muted text-sm">Data ilustrasi · '
            + (example.builtAt ? 'Dimuat ' + html(date(example.builtAt)) + ' · ' + html(example.count) + ' entri saat demo dijalankan'
                : trainingSize + ' entri tersedia · contoh awal')
            + '</p></div><button type="button" class="btn btn-secondary" data-clear-model>Kosongkan contoh</button></div><div class="tree-board">' + graphic
            + '</div></section>'
            + (example.settings === 'single' ? '' : '<section class="panel padded content-section"><div class="section-header"><div><h2>Perhitungan simpul akar</h2>'
                + '<p class="muted text-sm">Angka tetap dari 14 kasus ilustrasi proposal.</p></div></div><div class="table-scroll">'
                + table([['Atribut', textCell('atribut')], ['Entropy awal', textCell('entropy')], ['Gain', textCell('gain')], ['Split information', textCell('split')], ['Gain ratio', textCell('ratio')]], metrics)
                + '</div></section>');
        one('[data-clear-model]', container).onclick = () => {
            if (!write('model', {settings: 'empty'})) return;
            message(feedback, 'Model demo dikosongkan.');
            render();
        };
    }

    button.onclick = () => {
        const rows = collection('training');
        if (rows.length < 4) {
            message(feedback, 'Data latih belum cukup untuk mencoba pembangunan pohon. Demo pembagian cabang menggunakan minimal empat entri.', true);
            return;
        }
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        message(feedback, 'Memuat simulasi pohon…');
        setTimeout(() => {
            const types = new Set(rows.map(row => row.kelas));
            const single = types.size === 1;
            const successful = write('model', {settings: single ? 'single' : 'pruned', kelas: rows[0].kelas, count: rows.length, builtAt: new Date().toISOString()});
            button.disabled = false;
            button.removeAttribute('aria-busy');
            if (successful) {
                message(feedback, single ? 'Seluruh data berada dalam satu kelas. Contoh pohon menampilkan satu simpul daun.'
                    : 'Pohon ilustrasi dimuat. Angka perhitungan mengikuti contoh tetap dari proposal.');
                render();
            } else {
                message(feedback, 'Pohon demo gagal disimpan.', true);
            }
        }, 300);
    };
    render();
}

function setupRules() {
    const filter = one('[data-rules-filter]');
    const container = one('[data-rules-table]');
    const button = one('[data-rules-export]');
    const filtered = () => currentRules().filter(item => !filter.value || item.kelas === filter.value);
    function render() {
        const rules = filtered();
        container.innerHTML = table([['Aturan', textCell('id')], ['Kondisi', textCell('condition')], ['Prioritas', row => tag(row.kelas)]],
            rules, filter.value ? 'Tidak ada aturan untuk kelas ini.' : 'Pohon belum tersedia. Bangun pohon untuk menampilkan aturan.');
        button.disabled = !rules.length;
    }
    filter.onchange = render;
    one('[data-rules-refresh]').onclick = () => { render(); toast('Tampilan aturan disegarkan.'); };
    button.onclick = () => {
        const csv = ['Aturan,Prioritas', ...filtered().map(item => '"' + ruleText(item).replaceAll('"', '""') + '","' + item.kelas + '"')].join('\r\n');
        const url = URL.createObjectURL(new Blob(['\uFEFF', csv], {type: 'text/csv;charset=utf-8'}));
        const anchor = document.createElement('a');
        anchor.href = url;
        anchor.download = 'aturan-c45-ilustrasi.csv';
        anchor.click();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    };
    render();
}

function setupEvaluation() {
    const button = one('[data-evaluate]');
    const feedback = one('[data-evaluation-message]');
    const container = one('[data-evaluation-content]');

    function render() {
        const evaluation = collection('evaluation');
        if (!evaluation.ranAt) {
            container.innerHTML = '<div class="panel padded"><h2>' + collection('training').length + ' entri data latih</h2>'
                + empty('Evaluasi demo belum dijalankan.') + '</div>';
            return;
        }
        const foldRows = variants[0].folds.map((_, index) => ({index: index + 1, first: pct(variants[0].folds[index]), second: pct(variants[1].folds[index])}));
        container.innerHTML = '<p class="muted text-sm mb-4">Simulasi dimuat ' + html(date(evaluation.ranAt)) + ' · '
            + html(evaluation.count) + ' entri tersedia saat dijalankan · hasil tetap menggunakan 14 contoh</p>'
            + '<div class="evaluation-grid">' + variants.map(variant => {
                const mean = average(variant.folds);
                const deviation = Math.sqrt(average(variant.folds.map(value => (value - mean) ** 2)));
                const precision = average(classes.map((_, index) => variant.confusion[index][index] / variant.confusion.reduce((sum, row) => sum + row[index], 0)));
                const recall = average(classes.map((_, index) => variant.confusion[index][index] / variant.confusion[index].reduce((sum, count) => sum + count, 0)));
                const matrix = classes.map((name, index) => ({name, values: variant.confusion[index]}));
                return '<section class="panel padded"><h2>' + html(variant.name) + '</h2><dl class="detail-list">'
                    + [['Akurasi rata-rata', pct(mean)], ['Simpangan baku', number(deviation) + ' poin'], ['Precision rata-rata', pct(100 * precision)], ['Recall rata-rata', pct(100 * recall)], ['Jumlah simpul', variant.nodes]]
                        .map(([label, value]) => '<div><dt>' + html(label) + '</dt><dd>' + html(value) + '</dd></div>').join('')
                    + '</dl><h3>Confusion matrix</h3><p class="muted text-sm mb-2">Baris aktual, kolom prediksi.</p><div class="table-scroll">'
                    + table([['Kelas', textCell('name')], ...classes.map((name, index) => [name, row => html(row.values[index])])], matrix)
                    + '</div></section>';
            }).join('') + '</div><section class="panel padded content-section"><h2>Akurasi per fold</h2><div class="table-scroll">'
            + table([['Fold', textCell('index')], ['Pohon penuh', textCell('first')], ['Setelah pruning', textCell('second')]], foldRows) + '</div></section>';
    }

    button.onclick = () => {
        const count = collection('training').length;
        if (count < 10) {
            message(feedback, 'Data belum cukup untuk mempratinjau 10 fold. Tambahkan data hingga tersedia sedikitnya 10 entri demo.', true);
            return;
        }
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        message(feedback, 'Memuat hasil evaluasi ilustrasi…');
        setTimeout(() => {
            const saved = write('evaluation', {count, ranAt: new Date().toISOString(), accuracy: pct(average(variants[0].folds))});
            message(feedback, saved ? 'Hasil evaluasi ilustrasi siap dilihat.' : 'Hasil evaluasi demo gagal disimpan.', !saved);
            button.disabled = false;
            button.removeAttribute('aria-busy');
            if (saved) render();
        }, 400);
    };
    render();
}
