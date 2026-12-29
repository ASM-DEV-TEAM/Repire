<?php

declare(strict_types=1);

namespace App\Controllers\Tenant;

use App\Controllers\BaseController;

use Config\Services;

class BranchSwitchController extends BaseController
{
    public function switch()
    {
        $branchId = (int) $this->request->getPost('branch_id');

        if ($branchId <= 0 || ! Services::auth()->switchBranch($branchId)) {
            return redirect()->back()
                ->with('error', 'You cannot switch to the selected branch.');
        }

        return redirect()->back()
            ->with('success', 'Active branch updated.');
    }
}
