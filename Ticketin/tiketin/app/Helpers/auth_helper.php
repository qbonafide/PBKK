<?php

/**
 * Helper autentikasi berbasis session.
 * Session 'auth' berisi: id, name, email, phone, role.
 */

if (! function_exists('auth_user')) {
    function auth_user(): ?array
    {
        return session('auth');
    }
}

if (! function_exists('auth_id')) {
    function auth_id(): ?int
    {
        $u = session('auth');

        return $u ? (int) $u['id'] : null;
    }
}

if (! function_exists('auth_role')) {
    function auth_role(): ?string
    {
        return session('auth')['role'] ?? null;
    }
}

if (! function_exists('has_role')) {
    function has_role(string ...$roles): bool
    {
        return in_array(auth_role(), $roles, true);
    }
}

if (! function_exists('is_staff')) {
    /** Admin, organizer, atau officer (punya akses ke management portal). */
    function is_staff(): bool
    {
        return has_role('admin', 'organizer', 'officer');
    }
}

if (! function_exists('home_for_role')) {
    function home_for_role(?string $role): string
    {
        return in_array($role, ['admin', 'organizer', 'officer'], true) ? url_to('admin.dashboard') : url_to('customer.tickets');
    }
}

if (! function_exists('setting')) {
    function setting(string $key): string
    {
        return model(\App\Models\SettingModel::class)->get($key);
    }
}
