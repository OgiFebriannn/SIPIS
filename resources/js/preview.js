export const one = (selector, root = document) => root.querySelector(selector);
export const all = (selector, root = document) => [...root.querySelectorAll(selector)];
export const data = JSON.parse(one('#preview-data')?.textContent ?? '{}');
const prefix = 'spk-daun-pisang:v1:';

export function read(key, fallback, storage = localStorage) {
    try {
        return JSON.parse(storage.getItem(prefix + key)) ?? fallback;
    } catch {
        return fallback;
    }
}

export function write(key, value, storage = localStorage) {
    try {
        storage.setItem(prefix + key, JSON.stringify(value));
        return true;
    } catch {
        toast('Browser tidak dapat menyimpan perubahan demo.');
        return false;
    }
}

export function drop(key, storage = sessionStorage) {
    storage.removeItem(prefix + key);
}

export const priorities = Object.keys(data.priorities ?? {});
export const role = () => read('role', null, sessionStorage);
export const model = () => read('model', { settings: 'pruned', builtAt: null });
export const recommendations = () => read('recommendations', data.diseases.flatMap(disease =>
    priorities.map(kelas => ({
        id: disease.id + '-' + kelas,
        a7: disease.name,
        kelas,
        action: data.priorities[kelas].action,
    })),
));

export function collection(key) {
    if (key === 'recommendations') return recommendations();
    return read(key, data[key] ?? []);
}

export function history() {
    return collection('history').filter(row => role() === 'admin' || row.owner === role());
}

const entity = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'};
export const html = value => String(value ?? '').replace(/[&<>"']/g, character => entity[character]);
export const tag = value => '<span class="tag priority-' + html(value?.toLowerCase()) + '">' + html(value) + '</span>';
export const empty = message => '<p class="empty">' + html(message) + '</p>';
export const textCell = key => row => html(row[key]);
export const date = value => value ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value)) : '—';
export const uuid = () => globalThis.crypto?.randomUUID?.() ?? Date.now() + '-' + Math.random().toString(36).slice(2);

export function table(columns, rows, message = 'Belum ada data.') {
    if (!rows.length) return empty(message);
    return '<table><thead><tr>' + columns.map(([label]) => '<th scope="col">' + html(label) + '</th>').join('')
        + '</tr></thead><tbody>' + rows.map(row => '<tr>' + columns.map(([, cell]) => '<td>' + cell(row) + '</td>').join('') + '</tr>').join('')
        + '</tbody></table>';
}

let toastTimer;
export function toast(text) {
    const notice = one('.toast');
    notice.textContent = text;
    notice.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { notice.hidden = true; }, 4200);
}

export function message(element, text, error = false) {
    element.textContent = text;
    element.hidden = !text;
    element.classList.toggle('error', error);
}

export function field(name, title, { description = '', value = '', options, numeric = false, textarea = false, required = true } = {}) {
    const attributes = 'name="' + html(name) + '"' + (required ? ' required' : '') + (description ? ' aria-describedby="hint-' + html(name) + '"' : '');
    let control = '<input ' + attributes + ' value="' + html(value) + '"' + (numeric ? ' inputmode="numeric" pattern="[0-9]+"' : '') + '>';
    if (textarea) control = '<textarea rows="3" ' + attributes + '>' + html(value) + '</textarea>';
    if (options) {
        control = '<select ' + attributes + '><option value="">Pilih…</option>'
            + options.map(option => '<option' + (value === option ? ' selected' : '') + '>' + html(option) + '</option>').join('') + '</select>';
    }
    return '<label class="field"><span>' + html(title) + '</span>' + control
        + (description ? '<small id="hint-' + html(name) + '">' + html(description) + '</small>' : '') + '</label>';
}

export function conditionFields(attributes, values = {}, showHelp = true) {
    return attributes.map(attribute => field(attribute.id, attribute.name, {
        description: showHelp ? attribute.help : '',
        options: attribute.options.length ? attribute.options : undefined,
        numeric: attribute.type === 'Numerik',
        value: values[attribute.id],
    })).join('');
}

export function ruleText(rule) {
    return rule.condition + ' → Prioritas ' + rule.kelas;
}

export function currentRules(example = model()) {
    if (example.settings === 'empty') return [];
    if (example.settings === 'single') {
        return [{id: 'R1', condition: 'Semua kondisi pada contoh satu kelas', kelas: example.kelas}];
    }
    return [
        {id: 'R1', speed: 'Cepat', condition: 'Jika kecepatan penyebaran (A6) = Cepat', kelas: 'Tinggi'},
        {id: 'R2', speed: 'Lambat', condition: 'Jika kecepatan penyebaran (A6) = Lambat', kelas: 'Rendah'},
        {id: 'R3', speed: 'Sedang', condition: 'Jika kecepatan penyebaran (A6) = Sedang', kelas: 'Sedang'},
    ];
}
