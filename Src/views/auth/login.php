<?php
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-bg-blob-1"></div>
    <div class="auth-bg-blob-2"></div>

    <div class="auth-card">
        <div class="auth-brand">
            <div class="brand-icon">
                <i class="fa-solid fa-cash-register"></i>
            </div>
            <h1 class="brand-title">Smart<span>Kasir</span></h1>
            <p class="brand-subtitle">Point of Sale System &mdash; Silakan masuk ke akun Anda</p>
        </div>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>" role="alert">
                <i class="fa-solid <?= $flash['type'] === 'danger' ? 'fa-circle-exclamation' : ($flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-info') ?>"></i>
                <span><?= htmlspecialchars($flash['message']) ?></span>
            </div>
        <?php endif; ?>

        <form action="/login" method="POST" id="form-login" autocomplete="off">
            <div class="form-group">
                <label for="username" class="form-label">Username Pengguna</label>
                <div class="input-container">
                    <i class="fa-regular fa-user input-icon"></i>
                    <input 
                        type="text" 
                        name="username" 
                        id="username" 
                        class="form-input" 
                        placeholder="Masukkan username Anda" 
                        maxlength="50"
                        value="<?= htmlspecialchars($oldUsername ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        required 
                        autofocus
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Kata Sandi</label>
                <div class="input-container">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <input 
                        type="password" 
                        name="password" 
                        id="password" 
                        class="form-input" 
                        placeholder="Masukkan kata sandi" 
                        required
                    >
                    <button 
                        type="button" 
                        class="toggle-password" 
                        onclick="togglePasswordVisibility('password', 'eye-icon')" 
                        title="Tampilkan / Sembunyikan Kata Sandi"
                        aria-label="Toggle password visibility"
                    >
                        <i class="fa-regular fa-eye" id="eye-icon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-primary" id="btn-submit-login" style="margin-top: 1.5rem;">
                <span>Masuk ke Sistem</span>
                <i class="fa-solid fa-arrow-right"></i>
            </button>
            <div id="login-inline-error" class="alert alert-danger" style="display: none; margin-top: 1rem; margin-bottom: 0;" role="alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span id="login-inline-error-text"></span>
            </div>
        </form>

        <script>
        document.getElementById('form-login')?.addEventListener('submit', function(e) {
            const userEl = document.getElementById('username');
            const passEl = document.getElementById('password');
            const errBox = document.getElementById('login-inline-error');
            const errText = document.getElementById('login-inline-error-text');
            const uVal = (userEl.value || '').trim();
            const pVal = (passEl.value || '').trim();

            userEl.style.borderColor = '';
            passEl.style.borderColor = '';
            errBox.style.display = 'none';

            if (!uVal) {
                e.preventDefault();
                userEl.style.borderColor = '#ef4444';
                errText.textContent = 'Username wajib diisi dan tidak boleh hanya berupa spasi kosong!';
                errBox.style.display = 'flex';
                userEl.focus();
                return;
            }
            if (uVal.length > 50) {
                e.preventDefault();
                userEl.style.borderColor = '#ef4444';
                errText.textContent = 'Username maksimal 50 karakter!';
                errBox.style.display = 'flex';
                userEl.focus();
                return;
            }
            if (!pVal) {
                e.preventDefault();
                passEl.style.borderColor = '#ef4444';
                errText.textContent = 'Kata sandi wajib diisi!';
                errBox.style.display = 'flex';
                passEl.focus();
            }
        });
        </script>

        <div style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px dashed var(--border); text-align: center;">
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.65rem;">
                Belum punya akun kasir atau admin?
            </p>
            <a href="/register" class="btn-outline" style="width: 100%; justify-content: center;">
                <i class="fa-solid fa-user-plus"></i>
                <span>Buat Akun Baru</span>
            </a>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../layouts/footer.php';
?>
