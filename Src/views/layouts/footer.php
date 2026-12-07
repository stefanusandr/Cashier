<?php
use SmartKasir\Utils\SessionManager;
$isLoggedIn = SessionManager::isLoggedIn();
?>
<?php if ($isLoggedIn): ?>
<footer class="app-footer">
    <div><strong>SmartKasir POS</strong> &copy; 2026 - Tugas Besar Rekayasa Perangkat Lunak / IMPAL Telkom University Surabaya</div>
</footer>
<?php endif; ?>

<script>
// Toggle Password Visibility
function togglePasswordVisibility(fieldId, iconId) {
    const field = document.getElementById(fieldId);
    const icon = document.getElementById(iconId);
    if (!field || !icon) return;

    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Dark Mode Toggle (mengikuti preferensi sistem secara default, override disimpan di localStorage)
(function() {
    const meta = document.querySelector('meta[name="color-scheme"]');
    const toggleBtn = document.getElementById('theme-toggle');
    if (!meta || !toggleBtn) return;

    const mql = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    const getSystemScheme = () => (mql && mql.matches ? 'dark' : 'light');
    const getRenderedScheme = () => {
        if (meta.content === 'dark' || meta.content === 'light') {
            return meta.content;
        }
        return getSystemScheme();
    };

    toggleBtn.addEventListener('click', function() {
        const target = getRenderedScheme() === 'dark' ? 'light' : 'dark';
        const system = getSystemScheme();
        try {
            if (target !== system) {
                localStorage.setItem('color-scheme', target);
                meta.content = target;
            } else {
                localStorage.removeItem('color-scheme');
                meta.content = 'light dark';
            }
        } catch (e) {
            meta.content = target;
        }
    });

    window.addEventListener('storage', function(ev) {
        if (ev.key === 'color-scheme') {
            meta.content = (ev.newValue === 'light' || ev.newValue === 'dark') ? ev.newValue : 'light dark';
        }
    });
})();
</script>
</body>
</html>
