<?php

namespace App\Services;

class ClientMenuService
{
    /**
     * Build the full sidebar menu array for the current user.
     *
     * Rekap Lembur / Rekap Piket are appended for a Perekap Lembur and Report SPPD for a Perekap SPPD
     * (see RecapRoleService). The live sidebar is config/adminlte.php filtered by ClientRoleMenuFilter;
     * this service is kept for any programmatic menu overrides.
     *
     * @return array
     */
    public function getMenus(): array
    {
        $menus = [
            // Navbar items
            [
                'type'          => 'navbar-search',
                'text'          => 'search',
                'topnav_right'  => true,
            ],
            [
                'type'          => 'fullscreen-widget',
                'topnav_right'  => true,
            ],
            // Sidebar items
            [
                'type' => 'sidebar-menu-search',
                'text' => 'search',
            ],
            [
                'text'   => 'Dashboard',
                'route'  => 'admin.dashboard',
                'icon'   => 'fas fa-fw fa-tachometer-alt',
                'active' => ['admin/dashboard'],
            ],
            ['header' => 'Manajemen'],
            [
                'text' => 'Lembur',
                'url'  => 'admin/lembur',
                'icon' => 'fas fa-fw fa-clock',
            ],
            [
                'text' => 'Piket',
                'url'  => 'admin/piket',
                'icon' => 'fas fa-fw fa-calendar-check',
            ],
            [
                'text' => 'SPPD',
                'url'  => 'admin/sppd',
                'icon' => 'fas fa-fw fa-plane',
            ],
        ];

        $roles = app(RecapRoleService::class);

        if ($roles->isPerekapLembur()) {
            $menus[] = [
                'text' => 'Rekap Lembur',
                'url'  => 'admin/rekap-lembur',
                'icon' => 'fas fa-fw fa-file-invoice',
            ];
            $menus[] = [
                'text' => 'Rekap Piket',
                'url'  => 'admin/rekap-piket',
                'icon' => 'fas fa-fw fa-file-invoice',
            ];
        }

        if ($roles->isPerekapSppd()) {
            $menus[] = [
                'text' => 'Report SPPD',
                'url'  => 'admin/report-sppd',
                'icon' => 'fas fa-fw fa-plane',
            ];
        }

        return $menus;
    }
}
