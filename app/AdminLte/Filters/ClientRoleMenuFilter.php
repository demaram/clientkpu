<?php

namespace App\AdminLte\Filters;

use App\Services\RecapRoleService;
use JeroenNoten\LaravelAdminLte\Menu\Filters\FilterInterface;

class ClientRoleMenuFilter implements FilterInterface
{
    /** Menu keys only a Perekap Lembur sees, and the approver keys hidden from them. */
    private const LEMBUR_RECAP_KEYS    = ['rekap-lembur', 'rekap-piket'];
    private const LEMBUR_APPROVER_KEYS = ['menu-lembur', 'menu-piket'];

    /** Menu keys only a Perekap SPPD sees, and the approver key hidden from them. */
    private const SPPD_RECAP_KEYS    = ['report-sppd'];
    private const SPPD_APPROVER_KEYS = ['menu-sppd'];

    /**
     * Per-request cache of the two Perekap flags, shared by all menu items, so the session/database is
     * read once per request.
     *
     * @var array{lembur: bool, sppd: bool}|null
     */
    private static ?array $flags = null;

    /**
     * Control menu item visibility per Perekap role (docs/adr/0005):
     *
     * - Perekap Lembur: sees Rekap Lembur / Rekap Piket; Lembur / Piket are hidden
     * - Perekap SPPD  : sees Report SPPD; SPPD is hidden
     * - an account may be both; an approver (neither) sees only Lembur / Piket / SPPD
     *
     * @param  array  $item  AdminLTE menu item array
     * @return array         Modified menu item (may include 'restricted' => true)
     */
    public function transform($item)
    {
        $key = $item['key'] ?? '';

        $flags = self::$flags ??= [
            'lembur' => app(RecapRoleService::class)->isPerekapLembur(),
            'sppd'   => app(RecapRoleService::class)->isPerekapSppd(),
        ];

        $restricted = (in_array($key, self::LEMBUR_RECAP_KEYS, true) && !$flags['lembur'])
            || (in_array($key, self::LEMBUR_APPROVER_KEYS, true) && $flags['lembur'])
            || (in_array($key, self::SPPD_RECAP_KEYS, true) && !$flags['sppd'])
            || (in_array($key, self::SPPD_APPROVER_KEYS, true) && $flags['sppd']);

        if ($restricted) {
            $item['restricted'] = true;
        }

        return $item;
    }

    /**
     * Forget the per-request cache (for tests, or after the flags change mid-request).
     *
     * @return void
     */
    public static function flushCache(): void
    {
        self::$flags = null;
    }
}
