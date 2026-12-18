<?php

namespace App\Providers;

use App\Models\Branch;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('*', function ($view) {
            if (! Schema::hasTable('branches')) {
                return;
            }

            $branches = Branch::orderByRaw("CASE WHEN type = 'head_office' THEN 0 ELSE 1 END")
                ->orderBy('name')
                ->get();

            $activeBranchId = session('active_branch_id');
            $activeBranch = $activeBranchId
                ? $branches->firstWhere('id', (int) $activeBranchId)
                : null;

            $view->with([
                'erpBranches' => $branches,
                'activeBranchId' => $activeBranch?->id,
                'activeBranch' => $activeBranch,
            ]);
        });
    }
}
