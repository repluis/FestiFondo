<?php

namespace Src\Shared\Infrastructure\Navigation;

/**
 * Lee el menú de config/navigation.php y lo prepara para la petición actual:
 * oculta las secciones privadas a los invitados y marca los enlaces activos.
 *
 * Lo usan los componentes layout/app-nav y layout/app-sidebar.
 */
final class Menu
{
    /**
     * Secciones visibles para el usuario actual, con 'active' en cada sección y enlace.
     *
     * @return array<int, array{key: string, label: string, sidebar: bool, active: bool, items: array<int, array{url: string, label: string, icon: string, active: bool}>}>
     */
    public static function sections(): array
    {
        $sections = [];

        foreach (config('navigation.sections', []) as $section) {
            if (! empty($section['auth']) && ! auth()->check()) {
                continue;
            }

            $items = array_map(
                fn (array $item) => $item + ['active' => self::isActive($item['url'])],
                $section['items'],
            );

            $sections[] = [
                'key'     => $section['key'],
                'label'   => $section['label'],
                'sidebar' => $section['sidebar'] ?? true,
                'active'  => in_array(true, array_column($items, 'active'), true),
                'items'   => $items,
            ];
        }

        return $sections;
    }

    /** ¿La URL actual es "Inicio"? */
    public static function isHome(): bool
    {
        return request()->is('/');
    }

    /** ¿La URL actual pertenece a este enlace (o a una subpágina suya)? */
    public static function isActive(string $url): bool
    {
        return request()->is(ltrim($url, '/').'*');
    }
}
