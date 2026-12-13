<?php

namespace App\Services\Caches\Traits\Campaign;

trait RoleCache
{
    /**
     * Build a list of dashboards setup for the campaign
     *
     * @return array[]
     */
    public function adminRole(): array
    {
        return $this->primary($this->activeCampaign()->id)->get('admin-role');
    }

    protected function formatAdminRole(): array
    {
        $role = $this->activeCampaign()->roles->where('is_admin', 1)->first();

        return [
            'id' => $role->id,
            'name' => $role->name,
        ];
    }
}
