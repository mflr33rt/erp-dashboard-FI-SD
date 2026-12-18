<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BranchSwitchController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $branchId = $request->input('branch_id');

        if (empty($branchId) || $branchId === 'all') {
            session()->forget('active_branch_id');
        } else {
            $branch = Branch::findOrFail($branchId);
            session(['active_branch_id' => $branch->id]);
        }

        return back()->with('success', 'Filter cabang berhasil diperbarui.');
    }
}
