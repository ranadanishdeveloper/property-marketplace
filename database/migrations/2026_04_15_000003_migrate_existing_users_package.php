<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $users = User::whereNull('package_id')
            ->whereHas('ownedTenants')
            ->get();

        foreach ($users as $user) {
            $tenants = Tenant::where('owner_id', $user->id)->with('package')->get();
            $packages = $tenants->pluck('package')->filter();

            if ($packages->isNotEmpty()) {
                $maxPackage = $packages->sortByDesc('max_organizations')->first();
                if ($maxPackage) {
                    $user->update(['package_id' => $maxPackage->id]);
                    echo "User {$user->id} -> Package {$maxPackage->name}\n";
                }
            }
        }
    }

    public function down(): void {}
};
