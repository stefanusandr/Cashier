<?php
namespace SmartKasir\Controllers;

use SmartKasir\Services\AuthService;
use SmartKasir\Models\Store;
use SmartKasir\Utils\SessionManager;

/**
 * Class AuthController
 * Menangani alur navigasi dan HTTP request autentikasi (Login & Logout).
 * Memenuhi kriteria Sprint 1 (UC-01).
 */
class AuthController
{
    private AuthService $authService;

    public function __construct(?AuthService $authService = null)
    {
        $this->authService = $authService ?? new AuthService();
    }

    /**
     * Menampilkan tampilan Form Login (IMK).
     * Jika pengguna sudah aktif login, langsung diarahkan ke Dashboard.
     */
    public function showLoginForm(): void
    {
        if (SessionManager::isLoggedIn()) {
            header('Location: /dashboard');
            exit;
        }

        $flash = SessionManager::getFlash();
        $oldUsername = $_SESSION['old_username'] ?? '';
        unset($_SESSION['old_username']);
        $pageTitle = 'Login - SmartKasir POS';

        // Render view
        require_once __DIR__ . '/../views/auth/login.php';
    }

    /**
     * Memproses permintaan POST login dari formulir.
     */
    public function processLogin(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /login');
            exit;
        }

        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        $result = $this->authService->login($username, $password);

        if ($result['success']) {
            unset($_SESSION['old_username']);
            SessionManager::setFlash('success', 'Selamat datang kembali, ' . htmlspecialchars($result['user']->getFullName()) . '!');
            header('Location: /dashboard');
            exit;
        } else {
            SessionManager::start();
            $trimmed = trim($username);
            if ($trimmed !== '' && strlen($trimmed) <= 50 && strpos($trimmed, '<') === false) {
                $_SESSION['old_username'] = $trimmed;
            }
            SessionManager::setFlash('danger', $result['message']);
            header('Location: /login');
            exit;
        }
    }

    /**
     * Menampilkan form registrasi akun baru.
     */
    public function showRegisterForm(): void
    {
        if (SessionManager::isLoggedIn()) {
            header('Location: /dashboard');
            exit;
        }

        $flash = SessionManager::getFlash();
        $oldReg = $_SESSION['old_register'] ?? [];
        unset($_SESSION['old_register']);
        $stores = Store::getAll();
        $pageTitle = 'Buat Akun Baru - SmartKasir POS';

        require_once __DIR__ . '/../views/auth/register.php';
    }

    /**
     * Memproses permintaan POST pembuatan akun baru.
     */
    public function processRegister(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /register');
            exit;
        }

        $result = $this->authService->register($_POST);

        if ($result['success']) {
            unset($_SESSION['old_register']);
            SessionManager::start();
            $_SESSION['old_username'] = trim((string)($_POST['username'] ?? ''));
            SessionManager::setFlash('success', $result['message']);
            header('Location: /login');
            exit;
        }

        SessionManager::start();
        $_SESSION['old_register'] = [
            'full_name' => trim((string)($_POST['full_name'] ?? '')),
            'username' => trim((string)($_POST['username'] ?? '')),
            'store_id' => trim((string)($_POST['store_id'] ?? '')),
            'role' => strtoupper(trim((string)($_POST['role'] ?? 'CASHIER'))),
        ];
        SessionManager::setFlash('danger', $result['message']);
        header('Location: /register');
        exit;
    }

    /**
     * Memproses permintaan logout pengguna dan membersihkan sesi.
     */
    public function logout(): void
    {
        $this->authService->logout();
        SessionManager::setFlash('info', 'Anda berhasil keluar dari sistem.');
        header('Location: /login');
        exit;
    }
}
