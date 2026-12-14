<?php
/**
 * Helper autentikasi & otorisasi berbasis session untuk AMP STORE.
 */

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return !empty($_SESSION['id_akun']) || !empty($_SESSION['username']);
    }
}

if (!function_exists('get_user_role')) {
    function get_user_role(): string
    {
        $raw_role = $_SESSION['role'] ?? ($_SESSION['level'] ?? ($_SESSION['status_user'] ?? ''));
        return strtolower(trim((string) $raw_role));
    }
}

if (!function_exists('require_login')) {
    function require_login(): void
    {
        if (!is_logged_in()) {
            header("Location: " . BASE_URL . "/login.php");
            exit;
        }
    }
}

if (!function_exists('require_admin')) {
    function require_admin(): void
    {
        require_login();

        if (get_user_role() !== 'admin') {
            $target = (get_user_role() === 'pelanggan')
                ? BASE_URL . "/pelanggan/index.php"
                : BASE_URL . "/login.php";
            header("Location: " . $target);
            exit;
        }
    }
}

if (!function_exists('get_home_url')) {
    function get_home_url(): string
    {
        $role = get_user_role();

        if ($role === 'admin') {
            return BASE_URL . "/admin/index.php";
        }

        if ($role === 'pelanggan') {
            return BASE_URL . "/pelanggan/index.php";
        }

        return BASE_URL . "/index.php";
    }
}

if (!function_exists('require_guest')) {
    function require_guest(): void
    {
        if (!is_logged_in()) {
            return;
        }

        $role = get_user_role();

        if ($role === 'admin' || $role === 'pelanggan') {
            header("Location: " . get_home_url());
            exit;
        }
    }
}
