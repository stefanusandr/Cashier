<?php
require_once __DIR__ . '/../layouts/header.php';
$oldStore = $oldReg['store_id'] ?? '';
$oldRole = $oldReg['role'] ?? 'CASHIER';
?>

<div class="auth-wrapper">
    <div class="auth-bg-blob-1"></div>
    <div class="auth-bg-blob-2"></div>

    <div class="auth-card" style="max-width: 500px;">
        <div class="auth-brand" style="margin-bottom: 1.5rem;">
            <div class="brand-icon">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <h1 class="brand-title">Buat Akun <span>SmartKasir</span></h1>
            <p class="brand-subtitle">Daftarkan akun kasir atau administrator cabang toko</p>
        </div>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>" role="alert">
                <i class="fa-solid <?= $flash['type'] === 'danger' ? 'fa-circle-exclamation' : ($flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-info') ?>"></i>
                <span><?= htmlspecialchars($flash['message']) ?></span>
            </div>
        <?php endif; ?>

        <form action="/register" method="POST" id="form-register" autocomplete="off" novalidate>
            <div id="reg-inline-error" class="alert alert-danger" style="display: none; margin-bottom: 1rem;" role="alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span id="reg-inline-error-text"></span>
            </div>

            <div class="form-group">
                <label for="reg-fullname" class="form-label">Nama Lengkap</label>
                <div class="input-container">
                    <i class="fa-regular fa-id-card input-icon"></i>
                    <input
                        type="text"
                        name="full_name"
                        id="reg-fullname"
                        class="form-input"
                        placeholder="Masukkan nama lengkap"
                        maxlength="100"
                        value="<?= htmlspecialchars($oldReg['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required
                        autofocus
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="reg-username" class="form-label">Username Pengguna</label>
                <div class="input-container">
                    <i class="fa-regular fa-user input-icon"></i>
                    <input
                        type="text"
                        name="username"
                        id="reg-username"
                        class="form-input"
                        placeholder="Contoh: budi_kasir"
                        maxlength="50"
                        value="<?= htmlspecialchars($oldReg['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                </div>
                <small style="color: var(--text-muted); font-size: 0.72rem;">3–50 karakter, hanya huruf, angka, dan garis bawah (_).</small>
            </div>

            <div style="display: grid; grid-template-columns: 1.25fr 1fr; gap: 0.75rem;">
                <div class="form-group">
                    <label for="reg-store" class="form-label">Cabang Toko</label>
                    <select name="store_id" id="reg-store" class="form-input form-input-plain" required>
                        <?php foreach ($stores as $st): ?>
                            <option value="<?= htmlspecialchars($st->getStoreId()) ?>"
                                <?= ($oldStore === $st->getStoreId()) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($st->getStoreName()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="reg-role" class="form-label">Peran (Role)</label>
                    <select name="role" id="reg-role" class="form-input form-input-plain" required>
                        <option value="CASHIER" <?= $oldRole === 'CASHIER' ? 'selected' : '' ?>>CASHIER (Kasir)</option>
                        <option value="ADMIN" <?= $oldRole === 'ADMIN' ? 'selected' : '' ?>>ADMIN (Pengelola)</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="reg-password" class="form-label">Kata Sandi</label>
                <div class="input-container">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <input
                        type="password"
                        name="password"
                        id="reg-password"
                        class="form-input"
                        placeholder="Minimal 6 karakter"
                        required
                    >
                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePasswordVisibility('reg-password', 'reg-eye-1')"
                        title="Tampilkan / Sembunyikan Kata Sandi"
                    >
                        <i class="fa-regular fa-eye" id="reg-eye-1"></i>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label for="reg-password-confirm" class="form-label">Konfirmasi Kata Sandi</label>
                <div class="input-container">
                    <i class="fa-solid fa-shield-halved input-icon"></i>
                    <input
                        type="password"
                        name="password_confirm"
                        id="reg-password-confirm"
                        class="form-input"
                        placeholder="Ulangi kata sandi"
                        required
                    >
                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePasswordVisibility('reg-password-confirm', 'reg-eye-2')"
                        title="Tampilkan / Sembunyikan Konfirmasi Kata Sandi"
                    >
                        <i class="fa-regular fa-eye" id="reg-eye-2"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-primary" style="margin-top: 0.75rem;">
                <i class="fa-solid fa-user-check"></i>
                <span>Daftar Akun Baru</span>
            </button>
        </form>

        <div style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px dashed var(--border); text-align: center;">
            <span style="font-size: 0.85rem; color: var(--text-muted);">Sudah punya akun?</span>
            <a href="/login" style="font-size: 0.85rem; font-weight: 700; color: var(--primary); text-decoration: none; margin-left: 0.25rem;">
                Masuk ke Sistem
            </a>
        </div>
    </div>
</div>

<script>
document.getElementById('form-register')?.addEventListener('submit', function(e) {
    const fullEl = document.getElementById('reg-fullname');
    const userEl = document.getElementById('reg-username');
    const passEl = document.getElementById('reg-password');
    const confEl = document.getElementById('reg-password-confirm');
    const errBox = document.getElementById('reg-inline-error');
    const errText = document.getElementById('reg-inline-error-text');

    [fullEl, userEl, passEl, confEl].forEach(el => el.style.borderColor = '');
    errBox.style.display = 'none';

    const full = (fullEl.value || '').trim();
    const user = (userEl.value || '').trim();
    const pass = passEl.value || '';
    const conf = confEl.value || '';

    let msg = '';
    let focusEl = null;

    if (!full) {
        msg = 'Nama lengkap wajib diisi!';
        focusEl = fullEl;
    } else if (!user) {
        msg = 'Username wajib diisi dan tidak boleh hanya spasi!';
        focusEl = userEl;
    } else if (user.length < 3 || user.length > 50) {
        msg = 'Username harus terdiri dari 3 hingga 50 karakter.';
        focusEl = userEl;
    } else if (!/^[a-zA-Z0-9_]+$/.test(user)) {
        msg = 'Username hanya boleh berisi huruf, angka, dan garis bawah (_).';
        focusEl = userEl;
    } else if (pass.trim().length < 6) {
        msg = 'Kata sandi minimal 6 karakter!';
        focusEl = passEl;
    } else if (pass !== conf) {
        msg = 'Konfirmasi kata sandi tidak cocok!';
        focusEl = confEl;
    }

    if (msg) {
        e.preventDefault();
        focusEl.style.borderColor = '#ef4444';
        errText.textContent = msg;
        errBox.style.display = 'flex';
        focusEl.focus();
    }
});
</script>

<?php
require_once __DIR__ . '/../layouts/footer.php';
?>
