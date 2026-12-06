<?php
namespace SmartKasir\Services;

use SmartKasir\Models\User;
use SmartKasir\Utils\SessionManager;

/**
 * Class AuthService
 * Bertanggung jawab atas logika bisnis autentikasi, enkripsi password, dan verifikasi sesi.
 * Mengimplementasikan kebutuhan SKPL-F01, SKPL-F02, dan NFR-SEC-01 (Sprint 1).
 */
class AuthService
{
    /**
     * Memproses autentikasi pengguna berdasarkan username dan kata sandi mentah.
     *
     * @param string $username
     * @param string $rawPassword
     * @return array [success => bool, message => string, user => ?User]
     */
    public function login(string $username, string $rawPassword): array
    {
        $username = trim($username);
        $rawPassword = trim($rawPassword);

        // Validasi input awal (Defensive Coding - Week 9)
        if ($username === '' || $rawPassword === '') {
            return [
                'success' => false,
                'message' => 'Username dan kata sandi wajib diisi (tidak boleh kosong atau hanya spasi).',
                'user' => null,
            ];
        }

        if (strlen($username) > 50) {
            return [
                'success' => false,
                'message' => 'Username maksimal 50 karakter.',
                'user' => null,
            ];
        }

        // Cari user di database melalui model User
        $user = User::findByUsername($username);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'Username atau kata sandi tidak valid.',
                'user' => null,
            ];
        }

        // Periksa status aktif akun
        if (!$user->isActive()) {
            return [
                'success' => false,
                'message' => 'Akun Anda dinonaktifkan. Silakan hubungi Administrator.',
                'user' => null,
            ];
        }

        // Verifikasi kecocokan password menggunakan BCrypt (NFR-SEC-01)
        if (!$user->verifyPassword($rawPassword)) {
            return [
                'success' => false,
                'message' => 'Username atau kata sandi tidak valid.',
                'user' => null,
            ];
        }

        // Ambil informasi toko terkait
        $store = $user->getStore();
        $storeName = $store ? $store->getStoreName() : 'Cabang Utama';

        // Daftarkan sesi pengguna melalui SessionManager
        SessionManager::setUser([
            'user_id' => $user->getUserId(),
            'username' => $user->getUsername(),
            'full_name' => $user->getFullName(),
            'role' => $user->getRole(),
            'store_id' => $user->getStoreId(),
            'store_name' => $storeName,
        ]);

        return [
            'success' => true,
            'message' => 'Autentikasi berhasil.',
            'user' => $user,
        ];
    }

    /**
     * Mengakhiri sesi pengguna aktif dan membersihkan cookie otentikasi.
     */
    public function logout(): void
    {
        SessionManager::destroy();
    }

    /**
     * Menghasilkan hash BCrypt aman dari password mentah (NFR-SEC-01).
     *
     * @param string $password
     * @return string
     */
    public function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
    }

    /**
     * Mendaftarkan akun pengguna baru dengan validasi defensif dan enkripsi BCrypt.
     *
     * @param array $data
     * @return array{success: bool, message: string}
     */
    public function register(array $data): array
    {
        $fullName = trim((string)($data['full_name'] ?? ''));
        $username = trim((string)($data['username'] ?? ''));
        $storeId = trim((string)($data['store_id'] ?? ''));
        $role = strtoupper(trim((string)($data['role'] ?? 'CASHIER')));
        $password = (string)($data['password'] ?? '');
        $passwordConfirm = (string)($data['password_confirm'] ?? '');

        if ($fullName === '') {
            return ['success' => false, 'message' => 'Nama lengkap wajib diisi!'];
        }
        if (mb_strlen($fullName) > 100) {
            return ['success' => false, 'message' => 'Nama lengkap maksimal 100 karakter.'];
        }

        if ($username === '') {
            return ['success' => false, 'message' => 'Username wajib diisi dan tidak boleh hanya spasi!'];
        }
        if (strlen($username) < 3 || strlen($username) > 50) {
            return ['success' => false, 'message' => 'Username harus terdiri dari 3 hingga 50 karakter.'];
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            return ['success' => false, 'message' => 'Username hanya boleh berisi huruf, angka, dan garis bawah (_).'];
        }
        if (User::findByUsername($username) !== null) {
            return ['success' => false, 'message' => "Username '{$username}' sudah digunakan. Silakan pilih username lain."];
        }

        if ($storeId === '' || \SmartKasir\Models\Store::findById($storeId) === null) {
            return ['success' => false, 'message' => 'Cabang toko yang dipilih tidak valid.'];
        }

        if (!in_array($role, ['ADMIN', 'CASHIER'], true)) {
            return ['success' => false, 'message' => 'Peran akun tidak valid.'];
        }

        if (trim($password) === '' || strlen($password) < 6) {
            return ['success' => false, 'message' => 'Kata sandi minimal 6 karakter dan tidak boleh kosong!'];
        }
        if ($password !== $passwordConfirm) {
            return ['success' => false, 'message' => 'Konfirmasi kata sandi tidak cocok!'];
        }

        $pdo = \SmartKasir\Config\Database::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO users (store_id, username, password_hash, full_name, role, is_active)
            VALUES (?, ?, ?, ?, ?, 1)
        ");

        $ok = $stmt->execute([
            $storeId,
            $username,
            $this->hashPassword($password),
            $fullName,
            $role,
        ]);

        if (!$ok) {
            return ['success' => false, 'message' => 'Gagal menyimpan akun baru ke basis data.'];
        }

        return ['success' => true, 'message' => "Akun '{$username}' berhasil dibuat! Silakan masuk."];
    }
}
