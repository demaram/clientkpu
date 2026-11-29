<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

class Sppd extends Model
{
    use SoftDeletes;

    protected $table = 'sppd';

    protected $guarded = [];

    /**
     * The karyawan who filed this SPPD. The `sppd` table links them through `user_id`.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function karyawan()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The karyawan's project placement this SPPD was filed under (holds their jabatan).
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function karyawanProject()
    {
        return $this->belongsTo(History::class, 'karyawan_project_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function approvalConfig()
    {
        return $this->belongsTo(SppdApprovalConfig::class, 'approval_config_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function costs()
    {
        return $this->hasMany(SppdCost::class, 'sppd_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function attachments()
    {
        return $this->hasMany(SppdAttachment::class, 'sppd_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function approvalLogs()
    {
        return $this->hasMany(SppdApprovalLog::class, 'sppd_id')->orderBy('acted_at')->orderBy('id');
    }

    /**
     * Scope to the SPPD of karyawan currently assigned to a Konfigurasi Approval SPPD whose Perekap SPPD
     * is this user (docs/adr/0005). Konfigurasi Lembur and its Perekap Lembur play no part.
     *
     * A config limited to a project only covers SPPD filed under that project. Karyawan who are not assigned
     * to any config, or whose assignment ended, are not covered; a karyawan moved to another config takes all
     * their SPPD with them.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  int  $userId  The Perekap SPPD's user id
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeCoveredByRecapUser($query, int $userId)
    {
        return $query->whereExists(function ($sub) use ($userId) {
            $sub->selectRaw('1')
                ->from('sppd_approval_config_assignments as sca')
                ->join('sppd_approval_configs as sac', 'sac.id', '=', 'sca.sppd_approval_config_id')
                ->whereColumn('sca.karyawan_id', 'sppd.user_id')
                ->whereColumn('sca.client_id', 'sppd.client_id')
                ->where('sca.is_active', true)
                ->where('sac.recap_user_id', $userId)
                ->where(function ($project) {
                    $project->whereNull('sac.project_id')
                        ->orWhereColumn('sac.project_id', 'sppd.project_id');
                });
        });
    }

    /**
     * Scope to a specific client.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  int  $clientId
     */
    public function scopeForClient($query, int $clientId)
    {
        return $query->where('client_id', $clientId);
    }
}
