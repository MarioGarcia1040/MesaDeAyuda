<?php
/*
 * Autor: Mario García - mariogarcia1040@gmail.com
 * Descripción: Helper para manejar la lógica del perfil del usuario.
 * 06-Octubre-2026 | 10-Diciembre-2026
 *
 * Todas las funciones aceptan un usuario opcional. Sin argumentos usan
 * al usuario en sesión, así que las vistas existentes (profile) siguen igual.
 */

use App\Models\UserProfilesModel;

if (! function_exists('actual_profile')) {
    /**
     * Perfil del usuario indicado (o del logueado si no se pasa ID).
     * Cachea por ID dentro de la misma petición.
     */
    function actual_profile(?int $userId = null): ?array
    {
        static $cache = [];

        $userId ??= auth()->id();

        if (! $userId) {
            return null;
        }

        if (! array_key_exists($userId, $cache)) {
            $cache[$userId] = (new UserProfilesModel())
                ->where('user_id', $userId)
                ->first();
        }

        return $cache[$userId];
    }
}

if (! function_exists('fullname')) {
    /**
     * Nombre completo del usuario indicado (o del logueado).
     * Si no tiene nombre ni apellido, devuelve el email.
     */
    function fullname(?object $user = null): string
    {
        $user ??= auth()->user();

        if (! $user) {
            return '';
        }

        $profile = actual_profile((int) $user->id);
        $nombre  = trim(($profile['nombre'] ?? '') . ' ' . ($profile['apellido'] ?? ''));

        return $nombre !== '' ? $nombre : (string) $user->email;
    }
}

if (! function_exists('user_avatar')) {
    /**
     * Avatar del usuario: foto si existe, si no iniciales.
     *
     * Uso en Mi cuenta:      user_avatar(96, 'mb-3', true)
     * Uso en Editar usuario: user_avatar(96, 'mb-3', true, $profileData, $user)
     *
     * @param array|object|null $profile Perfil ya cargado (opcional)
     * @param object|null       $user    Usuario dueño del avatar (opcional)
     */
    function user_avatar(
        int $size = 96,
        string $class = '',
        bool $zoom = false,
        array|object|null $profile = null,
        ?object $user = null
    ): string {
        // Sin perfil ni usuario explícito: usar el logueado
        if ($profile === null && $user === null) {
            $user = auth()->user();
        }

        // Sin perfil pero con usuario: cargarlo
        if ($profile === null) {
            if (! $user) {
                return '';
            }

            $profile = actual_profile((int) $user->id);
        } elseif (is_object($profile)) {
            $profile = method_exists($profile, 'toArray')
                ? $profile->toArray()
                : (array) $profile;
        }

        $profile ??= [];

        // El email viene del usuario; el perfil normalmente no lo tiene
        $email = (string) ($user->email ?? ($profile['email'] ?? ''));

        $foto = $profile['foto']
            ?? $profile['photo']
            ?? null;

        $nombre = trim(
            $profile['nombre']
                ?? $profile['first_name']
                ?? ''
        );

        $apellido = trim(
            $profile['apellido']
                ?? $profile['last_name']
                ?? ''
        );

        if (! empty($foto)) {
            $foto  = rawurlencode($foto);
            $attrs = '';
            $style = 'object-fit: cover';

            if ($zoom) {
                $attrs  = ' data-full="' . esc(site_url('profile/avatar/real/' . $foto)) . '"';
                $class .= ' avatar-zoom';
                $style .= '; cursor: zoom-in';
            }

            return sprintf(
                '<img src="%s"%s class="rounded-circle %s" width="%d" height="%d" style="%s" alt="Foto de perfil">',
                esc(site_url('profile/avatar/small/' . $foto)),
                $attrs,
                esc(trim($class)),
                $size,
                $size,
                $style
            );
        }

        $iniciales = ($nombre !== '' || $apellido !== '')
            ? mb_substr($nombre, 0, 1) . mb_substr($apellido, 0, 1)
            : mb_substr(trim($email), 0, 2);

        $iniciales = mb_strtoupper($iniciales) ?: '?';

        return sprintf(
            '<div class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center %s" style="width:%dpx;height:%dpx;font-size:%dpx" aria-hidden="true">%s</div>',
            esc($class),
            $size,
            $size,
            (int) round($size * 0.4),
            esc($iniciales)
        );
    }
}