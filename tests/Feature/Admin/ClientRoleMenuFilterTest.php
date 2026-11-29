<?php

namespace Tests\Feature\Admin;

use App\AdminLte\Filters\ClientRoleMenuFilter;
use App\Services\RecapRoleService;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

/**
 * Primova sidebar per Perekap role (docs/adr/0005): Perekap Lembur gets Rekap Lembur / Rekap Piket instead
 * of the Lembur / Piket approver menus; Perekap SPPD gets Report SPPD instead of the SPPD approver menu; an
 * account that is both gets both sets; an approver gets only the approver menus.
 */
class ClientRoleMenuFilterTest extends TestCase
{
    private const KEYS = ['menu-lembur', 'menu-piket', 'menu-sppd', 'rekap-lembur', 'rekap-piket', 'report-sppd'];

    /**
     * Menu keys left visible for the given session flags.
     *
     * @param  bool  $perekapLembur
     * @param  bool  $perekapSppd
     * @return string[]
     */
    private function visible(bool $perekapLembur, bool $perekapSppd): array
    {
        Session::put(RecapRoleService::LEMBUR_SESSION_KEY, $perekapLembur);
        Session::put(RecapRoleService::SPPD_SESSION_KEY, $perekapSppd);
        ClientRoleMenuFilter::flushCache();

        $filter = new ClientRoleMenuFilter();

        return array_values(array_filter(self::KEYS, fn ($key) => empty($filter->transform(['key' => $key])['restricted'])));
    }

    /**
     * @return void
     */
    public function test_approver_sees_only_approver_menus(): void
    {
        $this->assertSame(['menu-lembur', 'menu-piket', 'menu-sppd'], $this->visible(false, false));
    }

    /**
     * @return void
     */
    public function test_perekap_lembur_keeps_the_sppd_approver_menu_and_gets_no_report_sppd(): void
    {
        $this->assertSame(['menu-sppd', 'rekap-lembur', 'rekap-piket'], $this->visible(true, false));
    }

    /**
     * @return void
     */
    public function test_perekap_sppd_keeps_lembur_and_piket_and_gets_report_sppd(): void
    {
        $this->assertSame(['menu-lembur', 'menu-piket', 'report-sppd'], $this->visible(false, true));
    }

    /**
     * @return void
     */
    public function test_account_that_is_both_gets_both_recap_sets(): void
    {
        $this->assertSame(['rekap-lembur', 'rekap-piket', 'report-sppd'], $this->visible(true, true));
    }
}
