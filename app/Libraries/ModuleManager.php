<?php

namespace App\Libraries;

/**
 * Membaca manifest setiap modul ERP (Modules/<Nama>/module.php)
 * dan menyusun menu sidebar secara otomatis.
 *
 * Manifest = file PHP yang me-return array:
 *
 *   return [
 *       'title'    => 'Human Resources',       // nama modul (wajib)
 *       'icon'     => 'fas fa-users',          // ikon FontAwesome
 *       'group'    => 'Modul',               // label grup di sidebar
 *       'order'    => 20,                      // urutan (kecil = atas)
 *       'enabled'  => true,                    // false = modul disembunyikan
 *       'roles'    => ['admin', 'manager'],    // opsional: hanya role ini yang melihat menu
 *       'url'      => 'hrm',                   // link langsung, ATAU:
 *       'children' => [                        // submenu
 *           ['title' => 'Employees', 'url' => 'hrm/employees'],
 *       ],
 *   ];
 *
 * Catatan: 'roles' hanya menyembunyikan menu. Pembatasan akses sebenarnya
 * dipasang di route modul: ['filter' => 'auth:admin,manager'].
 */
class ModuleManager
{
    /** @var array<string, array>|null */
    private static ?array $modules = null;

    /**
     * @return array<string, array> semua modul aktif, terurut (key = nama folder modul)
     */
    public static function all(): array
    {
        if (self::$modules !== null) {
            return self::$modules;
        }

        $found = [];
        $dirs  = glob(ROOTPATH . 'Modules' . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: [];

        foreach ($dirs as $dir) {
            $name = basename($dir);
            $file = $dir . DIRECTORY_SEPARATOR . 'module.php';

            if ($name[0] === '_' || ! is_file($file)) {
                continue;
            }

            $manifest = require $file;

            if (! is_array($manifest) || ($manifest['enabled'] ?? true) === false) {
                continue;
            }

            $found[$name] = $manifest + [
                'title'    => $name,
                'icon'     => 'fas fa-cube',
                'group'    => 'Modul',
                'order'    => 100,
                'roles'    => [],
                'url'      => null,
                'children' => [],
            ];
            $found[$name]['name'] = $name;
        }

        uasort($found, static fn (array $a, array $b): int => [$a['order'], $a['title']] <=> [$b['order'], $b['title']]);

        return self::$modules = $found;
    }

    /**
     * Menu sidebar yang boleh dilihat role ini, dikelompokkan per label grup.
     *
     * @return array<string, list<array>>
     */
    public static function menuFor(?string $role): array
    {
        $groups = [];

        foreach (self::all() as $module) {
            if ($module['roles'] !== [] && ! in_array($role, $module['roles'], true)) {
                continue;
            }

            $groups[$module['group']][] = $module;
        }

        return $groups;
    }

    /** Apakah $url (path relatif, tanpa slash depan) sedang aktif untuk path request? */
    public static function isActive(?string $url, string $currentPath): bool
    {
        if ($url === null || $url === '') {
            return false;
        }

        $url     = trim($url, '/');
        $current = trim($currentPath, '/');

        return $current === $url || str_starts_with($current, $url . '/');
    }

    /**
     * Apakah item menu aktif? Selain prefix 'url', item boleh punya 'match'
     * (pola glob yang juga dianggap aktif) dan 'except' (pola glob yang
     * membatalkan status aktif; menang atas 'match').
     */
    public static function itemIsActive(array $item, string $currentPath): bool
    {
        $current = trim($currentPath, '/');

        foreach ($item['except'] ?? [] as $pattern) {
            if (fnmatch(trim((string) $pattern, '/'), $current)) {
                return false;
            }
        }
        foreach ($item['match'] ?? [] as $pattern) {
            if (fnmatch(trim((string) $pattern, '/'), $current)) {
                return true;
            }
        }

        return self::isActive($item['url'] ?? null, $currentPath);
    }

    /** Modul punya menu yang aktif? (untuk membuka submenu otomatis) */
    public static function moduleIsActive(array $module, string $currentPath): bool
    {
        if (self::isActive($module['url'], $currentPath)) {
            return true;
        }

        return self::childrenHaveActiveUrl($module['children'], $currentPath);
    }

    /**
     * Whether any submenu item or descendant matches the current path.
     *
     * @param list<array> $children
     */
    public static function childrenHaveActiveUrl(array $children, string $currentPath): bool
    {
        foreach ($children as $child) {
            if (self::itemIsActive($child, $currentPath)) {
                return true;
            }
            if (self::childrenHaveActiveUrl($child['children'] ?? [], $currentPath)) {
                return true;
            }
        }

        return false;
    }
}
