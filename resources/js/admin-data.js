import { collection, conditionFields, data, field, html, message, one, priorities, table, tag, textCell, toast, uuid, write } from './preview';

export function setupDataModule() {
    const module = one('[data-module]');
    if (!module) return;

    const key = module.dataset.module;
    const search = one('[data-search]', module);
    const filter = one('[data-filter]', module);
    const rows = one('[data-rows]', module);
    const total = one('[data-total]', module);
    const dialog = one('[data-dialog]');
    const dialogTitle = one('[data-dialog-title]', dialog);
    const dialogBody = one('[data-dialog-body]', dialog);
    const imageByName = new Map(data.diseases.map(disease => [disease.name, disease.image]));
    const names = data.diseases.map(disease => disease.name);

    const columns = {
        diseases: [
            ['Penyakit', row => '<span class="table-disease"><img alt="" src="' + html(imageByName.get(row.name)) + '"><strong>' + html(row.name) + '</strong></span>'],
            ['Deskripsi', textCell('description')],
        ],
        recommendations: [['Penyakit', textCell('a7')], ['Prioritas', row => tag(row.kelas)], ['Tindakan', textCell('action')]],
        attributes: [
            ['Kode', row => '<span class="tag">' + html(row.code) + '</span>'],
            ['Atribut', textCell('name')],
            ['Tipe', textCell('type')],
            ['Nilai atau satuan', row => html(row.values || [row.options?.join(', '), row.unit].filter(Boolean).join(' · ') || '—')],
        ],
        training: [
            ['Penyakit', textCell('a7')],
            ...data.attributes.slice(0, 6).map(attribute => [attribute.short, textCell(attribute.id)]),
            ['Prioritas', row => tag(row.kelas)],
            ['Jenis data', textCell('source')],
        ],
    };

    const title = {diseases: 'penyakit', recommendations: 'rekomendasi', attributes: 'atribut', training: 'data latih'}[key];
    if (key === 'diseases' || key === 'training') {
        columns[key].push(['Aksi', row => actions(row, true)]);
    } else {
        columns[key].push(['Aksi', row => actions(row, false)]);
    }

    function actions(row, canDelete) {
        return '<div class="row-actions"><button class="text-link" data-edit="' + html(row.id) + '">Ubah</button>'
            + (canDelete ? '<button class="text-link danger" data-delete="' + html(row.id) + '">Hapus</button>' : '') + '</div>';
    }

    function render() {
        const source = collection(key);
        const query = search.value.trim().toLocaleLowerCase('id');
        const filtered = source.filter(row => (!filter?.value || row.source === filter.value)
            && Object.entries(row).some(([column, value]) => column !== 'id' && String(value).toLocaleLowerCase('id').includes(query)));
        rows.innerHTML = table(columns[key], filtered, query || filter?.value ? 'Tidak ada data yang cocok.' : 'Belum ada ' + title + '.');
        total.textContent = filtered.length === source.length ? source.length + ' entri' : filtered.length + ' dari ' + source.length + ' entri';
    }

    function fields(row) {
        if (key === 'diseases') {
            return field('name', 'Nama penyakit', {options: names, value: row.name})
                + field('description', 'Deskripsi', {textarea: true, value: row.description, required: false});
        }
        if (key === 'attributes') {
            return '<div class="field-grid">'
                + field('code', 'Kode atribut', {options: data.attributes.map(attribute => attribute.code), value: row.code})
                + field('name', 'Nama atribut', {value: row.name})
                + field('type', 'Tipe', {options: ['Kategorikal', 'Numerik'], value: row.type})
                + field('values', 'Nilai atau satuan', {value: row.values || row.unit || row.options?.join(', '), required: false})
                + '</div>';
        }
        if (key === 'recommendations') {
            return '<div class="field-grid">' + field('a7', 'Penyakit', {options: names, value: row.a7})
                + field('kelas', 'Kelas prioritas', {options: priorities, value: row.kelas}) + '</div>'
                + field('action', 'Teks tindakan', {textarea: true, value: row.action});
        }
        return '<div class="field-grid">' + conditionFields(data.attributes, row, false)
            + field('kelas', 'Kelas prioritas', {options: priorities, value: row.kelas}) + '</div>';
    }

    function edit(row) {
        const editing = Boolean(row.id);
        dialogTitle.textContent = (editing ? 'Ubah ' : 'Tambah ') + title;
        const fixture = !editing && {
            diseases: {key: 'name', value: 'Cordana', label: 'Cordana'},
            attributes: {key: 'code', value: 'A6', label: 'A6 Kecepatan penyebaran'},
        }[key];
        const fixtureAvailable = fixture && collection(key).some(item => item[fixture.key] === fixture.value);
        const fixtureControl = fixtureAvailable
            ? '<details class="demo-fixture"><summary>Uji dengan susunan awal khusus</summary><p>Aktifkan skenario penambahan '
                + html(fixture.label) + '. Saat disimpan, entri contoh yang lama akan diganti.</p>'
                + '<label><input type="checkbox" name="use-fixture"> Aktifkan skenario tambah</label></details>'
            : '';
        dialogBody.innerHTML = '<form data-module-form>' + fields(row) + fixtureControl
            + '<p class="notice error" role="alert" hidden></p><div class="form-actions"><button type="button" class="btn btn-secondary" data-cancel>Batal</button>'
            + '<button type="submit" class="btn btn-primary">Simpan</button></div></form>';
        const form = one('form', dialogBody);
        one('[data-cancel]', form).onclick = () => dialog.close();
        form.addEventListener('submit', event => {
            event.preventDefault();
            const values = Object.fromEntries([...new FormData(form)].map(([fieldName, value]) => [fieldName, value.trim()]));
            const useFixture = Boolean(values['use-fixture']);
            delete values['use-fixture'];
            const saved = {...row, ...values, id: row.id ?? uuid()};
            const error = one('.notice', form);
            if (useFixture && saved[fixture.key] !== fixture.value) {
                message(error, 'Pilih ' + fixture.label + ' untuk menggunakan skenario ini.', true);
                return;
            }
            const items = collection(key).filter(item => !useFixture || item[fixture.key] !== fixture.value);

            if ((key === 'attributes' && !saved.name) || (key === 'recommendations' && !saved.action)) {
                message(error, 'Lengkapi semua isian wajib.', true);
                return;
            }
            if (key === 'diseases' && editing && row.name !== saved.name && collection('training').some(item => item.a7 === row.name)) {
                message(error, 'Nama penyakit masih dipakai pada data latih.', true);
                return;
            }
            if (key === 'diseases' && items.some(item => item.id !== saved.id && item.name === saved.name)) {
                message(error, 'Penyakit ini sudah tercatat.', true);
                return;
            }
            if (key === 'attributes' && !editing) {
                const definition = data.attributes.find(attribute => attribute.code === saved.code);
                saved.help = definition.help;
                saved.short = definition.short;
                saved.options = definition.options;
                saved.unit = definition.unit;
            }
            if (key === 'attributes' && items.some(item => item.id !== saved.id && item.code === saved.code)) {
                message(error, 'Kode atribut ini sudah tercatat.', true);
                return;
            }
            if (key === 'training') saved.source = row.source ?? 'Tambahan demo';

            const next = editing ? items.map(item => item.id === saved.id ? saved : item) : [...items, saved];
            if (!write(key, next)) return;
            dialog.close();
            render();
            toast(editing ? 'Perubahan berhasil disimpan.' : 'Data berhasil ditambahkan.');
        });
        dialog.showModal();
    }

    function confirmDelete(row) {
        dialogTitle.textContent = 'Hapus ' + title + '?';
        const name = key === 'diseases' ? row.name : row.a7 + ' · Prioritas ' + row.kelas;
        dialogBody.innerHTML = '<p>Entri <strong>' + html(name) + '</strong> akan dihapus dari data demo di browser ini.</p>'
            + '<p class="notice error" role="alert" hidden></p><div class="form-actions"><button class="btn btn-secondary" data-cancel>Batal</button>'
            + '<button class="btn btn-danger" data-confirm>Hapus</button></div>';
        one('[data-cancel]', dialogBody).onclick = () => dialog.close();
        one('[data-confirm]', dialogBody).onclick = () => {
            if (key === 'diseases' && collection('training').some(item => item.a7 === row.name)) {
                message(one('.notice', dialogBody), 'Penyakit masih dipakai pada data latih.', true);
                return;
            }
            if (!write(key, collection(key).filter(item => item.id !== row.id))) return;
            dialog.close();
            render();
            toast('Data berhasil dihapus.');
        };
        dialog.showModal();
    }

    search.addEventListener('input', render);
    filter?.addEventListener('change', render);
    one('[data-add]').onclick = () => edit({});
    rows.addEventListener('click', event => {
        const editId = event.target.closest('[data-edit]')?.dataset.edit;
        const deleteId = event.target.closest('[data-delete]')?.dataset.delete;
        const row = collection(key).find(item => item.id === (editId ?? deleteId));
        if (row) editId ? edit(row) : confirmDelete(row);
    });
    render();
}
