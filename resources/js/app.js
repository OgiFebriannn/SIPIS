import { setupDataModule } from './admin-data';
import { setupModel } from './admin-model';
import { setupClassification, setupHistory } from './classification';
import { all, collection, drop, message, model, one, role, write } from './preview';

const login = document.body.dataset.login;

function setupLogin() {
    const form = one('[data-login-form]');
    if (!form) return;
    const {username, password} = form.elements;
    const feedback = one('[data-login-message]');
    const reason = new URLSearchParams(location.search).get('pesan');
    if (reason === 'keluar') message(feedback, 'Kamu sudah keluar dari akun demo.');
    if (reason === 'masuk') message(feedback, 'Masuk untuk membuka halaman tersebut.');
    if (reason === 'sesi') message(feedback, 'Sesi demo berakhir. Silakan masuk kembali.');

    const toggle = one('[data-password]');
    toggle.onclick = () => {
        const visible = password.type === 'password';
        password.type = visible ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(visible));
        toggle.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    };
    all('[data-account]').forEach(button => {
        button.onclick = () => {
            username.value = button.dataset.account;
            password.value = 'demo123';
            username.setCustomValidity('');
            password.setCustomValidity('');
            message(one('[data-login-error]'), '');
            username.focus();
        };
    });
    form.onsubmit = event => {
        event.preventDefault();
        const name = username.value.trim().toLowerCase();
        if (!['admin', 'pengguna'].includes(name) || password.value !== 'demo123') {
            message(one('[data-login-error]'), 'Nama pengguna atau kata sandi tidak sesuai.', true);
            return;
        }
        if (role() !== name) {
            drop('draft');
            drop('result');
        }
        if (write('role', name, sessionStorage)) location.assign(form.dataset[name]);
    };
}

function setupWorkspace(workspace) {
    const currentRole = role();
    if (!currentRole) {
        location.replace(login + '?pesan=masuk');
        return;
    }
    if (currentRole !== workspace.dataset.protected) {
        const denied = one('[data-access-denied]');
        const back = one('[data-own-dashboard]');
        if (currentRole === 'admin') back.href = back.dataset.admin;
        denied.hidden = false;
        return;
    }

    workspace.hidden = false;
    const menu = one('[data-menu]');
    const sidebar = one('#sidebar');
    const workspaceBody = one('.workspace-body');
    const desktop = matchMedia('(min-width: 900px)');
    function toggleMenu(open, restoreFocus = false) {
        workspace.classList.toggle('menu-open', open);
        menu.setAttribute('aria-expanded', String(open));
        menu.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
        sidebar.inert = !open && !desktop.matches;
        workspaceBody.inert = open;
        if (open) one('nav a', sidebar)?.focus();
        if (restoreFocus) menu.focus();
    }
    toggleMenu(false);
    menu.onclick = () => toggleMenu(menu.getAttribute('aria-expanded') === 'false');
    one('[data-menu-close]').onclick = () => toggleMenu(false, true);
    one('[data-sidebar-close]').onclick = () => toggleMenu(false, true);
    desktop.addEventListener('change', () => toggleMenu(false));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && workspace.classList.contains('menu-open')) toggleMenu(false, true);
    });
    one('[data-logout]').onclick = () => {
        ['role', 'draft', 'result'].forEach(key => drop(key));
        location.replace(login + '?pesan=keluar');
    };
    window.addEventListener('pageshow', event => {
        if (event.persisted && role() !== currentRole) {
            workspace.hidden = true;
            location.replace(login + '?pesan=sesi');
        }
    });

    all('[data-count]').forEach(item => { item.textContent = collection(item.dataset.count).length; });
    const status = one('[data-model-status]');
    if (status) status.textContent = model().settings === 'empty' ? 'Belum tersedia' : 'Ilustrasi tersedia';
    const accuracy = one('[data-dashboard-accuracy]');
    if (accuracy && collection('evaluation').accuracy) accuracy.textContent = collection('evaluation').accuracy + ' · demo';

    const screen = document.body.dataset.screen;
    setupHistory(currentRole);
    setupDataModule();
    setupModel(screen);
    setupClassification(screen);
}

document.addEventListener('invalid', event => {
    const input = event.target;
    if (input.validity.valueMissing) input.setCustomValidity('Isian ini wajib diisi.');
    if (input.validity.patternMismatch) input.setCustomValidity('Masukkan bilangan bulat nol atau lebih.');
}, true);
document.addEventListener('input', event => event.target.setCustomValidity?.(''));
document.addEventListener('change', event => event.target.setCustomValidity?.(''));

const workspace = one('[data-protected]');
if (workspace) setupWorkspace(workspace);
else setupLogin();
