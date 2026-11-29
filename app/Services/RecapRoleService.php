<?php

namespace App\Services;

use App\Models\LemburApprovalConfig;
use App\Models\SppdApprovalConfig;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * Whether the signed-in client account is a Perekap Lembur and/or a Perekap SPPD. The two are separate
 * (docs/adr/0005): Perekap Lembur gets Rekap Lembur / Rekap Piket, Perekap SPPD gets Report SPPD, and
 * one account may be both. Both flags are cached in the session at login; a session without a flag asks
 * the database once. A Perekap changed in SIP - KPU therefore shows in the menu after the next login, as
 * with Perekap Lembur; the Report SPPD route itself always checks the database.
 */
class RecapRoleService
{
    public const LEMBUR_SESSION_KEY = 'is_recap_user';
    public const SPPD_SESSION_KEY   = 'is_sppd_recap_user';

    /**
     * Store both flags in the session for this user (called at login).
     *
     * @param  int  $userId
     * @return void
     */
    public function remember(int $userId): void
    {
        Session::put(self::LEMBUR_SESSION_KEY, $this->perekapLemburInDatabase($userId));
        Session::put(self::SPPD_SESSION_KEY, $this->perekapSppdInDatabase($userId));
    }

    /**
     * Is the signed-in user the Perekap Lembur of at least one Konfigurasi Lembur?
     *
     * @return bool
     */
    public function isPerekapLembur(): bool
    {
        return $this->flag(self::LEMBUR_SESSION_KEY, fn (int $id) => $this->perekapLemburInDatabase($id));
    }

    /**
     * Is the signed-in user the Perekap SPPD of at least one Konfigurasi Approval SPPD?
     *
     * @return bool
     */
    public function isPerekapSppd(): bool
    {
        return $this->flag(self::SPPD_SESSION_KEY, fn (int $id) => $this->perekapSppdInDatabase($id));
    }

    /**
     * Database check for Perekap Lembur.
     *
     * @param  int  $userId
     * @return bool
     */
    public function perekapLemburInDatabase(int $userId): bool
    {
        return LemburApprovalConfig::where('recap_user_id', $userId)->exists();
    }

    /**
     * Database check for Perekap SPPD.
     *
     * @param  int  $userId
     * @return bool
     */
    public function perekapSppdInDatabase(int $userId): bool
    {
        return SppdApprovalConfig::where('recap_user_id', $userId)->exists();
    }

    /**
     * Read a flag from the session, or from the database (then stored in the session) when it has none.
     *
     * @param  string  $key
     * @param  callable(int): bool  $fromDatabase
     * @return bool
     */
    private function flag(string $key, callable $fromDatabase): bool
    {
        if (Session::has($key)) {
            return (bool) Session::get($key);
        }

        // Auth::id() may be null on routes guarded only by client.auth (not Laravel's auth middleware).
        $userId = Auth::id() ?? data_get(Session::get('user'), 'id');

        if (!$userId) {
            return false;
        }

        // Sessions from before a flag existed (e.g. logged in before deploy): ask once, then remember it.
        $value = $fromDatabase((int) $userId);
        Session::put($key, $value);

        return $value;
    }
}
