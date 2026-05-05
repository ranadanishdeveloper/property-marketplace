<?php

namespace App\Services;

use App\Models\MarketplacePackage;
use App\Models\MarketplaceSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarketplacePackageService
{
    protected StripeService $stripeService;

    public function __construct(StripeService $stripeService)
    {
        $this->stripeService = $stripeService;
    }

    public function listForTenant(string $tenantId, ?string $role = null)
    {
        $query = MarketplacePackage::on('central')
            ->where('tenant_id', $tenantId)
            ->orderBy('role')
            ->orderBy('price');

        if ($role) {
            $query->where('role', $role);
        }

        return $query->get();
    }

    public function create(array $data)
    {
        return DB::connection('central')->transaction(function () use ($data) {
            $package = MarketplacePackage::create($data);

            if (!$package->is_free && (float)$package->price > 0) {
                $this->stripeService->createPrice($package);
            }

            return $package;
        });
    }

    public function update(MarketplacePackage $package, array $data)
    {
        return DB::connection('central')->transaction(function () use ($package, $data) {
            $oldPrice = (float) $package->price;
            $oldName = $package->name;
            $oldFeatures = $package->features;

            $package->update($data);

            $priceChanged = (float)$package->price !== $oldPrice;
            $nameChanged = $package->name !== $oldName;
            $featuresChanged = json_encode($package->features) !== json_encode($oldFeatures);

            if (!$package->is_free && (float)$package->price > 0) {
                if ($priceChanged || $nameChanged || $featuresChanged) {
                    // Create a new price in Stripe if price changed
                    // If only name/features changed, we could update the product, 
                    // but createPrice handles product retrieval/update anyway.
                    $this->stripeService->createPrice($package);
                }
            } else {
                // If it became free, we clear stripe IDs (optional, but keep it clean)
                $package->update([
                    'stripe_price_id' => null,
                    'stripe_product_id' => null,
                ]);
            }

            return $package;
        });
    }

    public function delete(MarketplacePackage $package)
    {
        // Check for active subscriptions
        $hasActiveSubs = MarketplaceSubscription::on('central')
            ->where('package_id', $package->id)
            ->whereIn('status', ['active', 'past_due', 'pending'])
            ->exists();

        if ($hasActiveSubs) {
            throw new \Exception('Cannot delete a marketplace package while active or pending subscriptions still reference it.');
        }

        return $package->delete();
    }

    public function toggleStatus(MarketplacePackage $package)
    {
        $package->update([
            'is_active' => !$package->is_active,
        ]);

        return $package;
    }
}
