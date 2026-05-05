<?php

namespace App\Http\Controllers\Organization;

use App\Http\Controllers\Controller;
use App\Models\MarketplacePackage;
use App\Models\Tenant;
use App\Services\MarketplacePackageService;
use Illuminate\Http\Request;

class MarketplacePackageController extends Controller
{
    protected MarketplacePackageService $packageService;

    public function __construct(MarketplacePackageService $packageService)
    {
        $this->packageService = $packageService;
    }

    public function index(Request $request, string $tenant)
    {
        $tenantModel = tenant();
        if (!$tenantModel || $tenantModel->id !== $tenant) {
            abort(404);
        }

        $packages = $this->packageService->listForTenant($tenantModel->id, $request->query('role'));
        $userOrganizations = Tenant::where('owner_id', $request->user()->id)->get(['id', 'name']);

        return view('org.marketplace-packages.index', [
            'tenant' => $tenantModel,
            'packages' => $packages,
            'organizations' => $userOrganizations,
        ]);
    }

    public function create(Request $request, string $tenant)
    {
        $tenantModel = tenant();
        if (!$tenantModel || $tenantModel->id !== $tenant) {
            abort(404);
        }

        $userOrganizations = Tenant::where('owner_id', $request->user()->id)->get(['id', 'name']);

        return view('org.marketplace-packages.create', [
            'tenant' => $tenantModel,
            'organizations' => $userOrganizations,
        ]);
    }

    public function store(Request $request, string $tenant)
    {
        $tenantModel = tenant();
        if (!$tenantModel || $tenantModel->id !== $tenant) {
            abort(404);
        }

        $validated = $this->validatePackage($request);
        $validated['tenant_id'] = $tenantModel->id;

        $this->packageService->create($validated);

        return redirect()
            ->route('org.marketplace-packages.index', ['tenant' => $tenant])
            ->with('success', 'Marketplace package created successfully.');
    }

    public function edit(Request $request, string $tenant, $id)
    {
        $tenantModel = tenant();
        if (!$tenantModel || $tenantModel->id !== $tenant) {
            abort(404);
        }

        $package = MarketplacePackage::on('central')
            ->where('tenant_id', $tenantModel->id)
            ->findOrFail($id);

        $userOrganizations = Tenant::where('owner_id', $request->user()->id)->get(['id', 'name']);

        return view('org.marketplace-packages.edit', [
            'tenant' => $tenantModel,
            'package' => $package,
            'organizations' => $userOrganizations,
        ]);
    }

    public function update(Request $request, string $tenant, $id)
    {
        $tenantModel = tenant();
        if (!$tenantModel || $tenantModel->id !== $tenant) {
            abort(404);
        }

        $package = MarketplacePackage::on('central')
            ->where('tenant_id', $tenantModel->id)
            ->findOrFail($id);

        $validated = $this->validatePackage($request, $package);

        $this->packageService->update($package, $validated);

        return redirect()
            ->route('org.marketplace-packages.index', ['tenant' => $tenant])
            ->with('success', 'Marketplace package updated successfully.');
    }

    public function destroy(Request $request, string $tenant, $id)
    {
        $tenantModel = tenant();
        if (!$tenantModel || $tenantModel->id !== $tenant) {
            abort(404);
        }

        $package = MarketplacePackage::on('central')
            ->where('tenant_id', $tenantModel->id)
            ->findOrFail($id);

        try {
            $this->packageService->delete($package);
            return redirect()
                ->route('org.marketplace-packages.index', ['tenant' => $tenant])
                ->with('success', 'Marketplace package deleted successfully.');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    public function toggleStatus(Request $request, string $tenant, $id)
    {
        $tenantModel = tenant();
        if (!$tenantModel || $tenantModel->id !== $tenant) {
            abort(404);
        }

        $package = MarketplacePackage::on('central')
            ->where('tenant_id', $tenantModel->id)
            ->findOrFail($id);

        $this->packageService->toggleStatus($package);

        return redirect()
            ->route('org.marketplace-packages.index', ['tenant' => $tenant])
            ->with('success', 'Marketplace package status updated successfully.');
    }

    protected function validatePackage(Request $request, ?MarketplacePackage $package = null): array
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'role' => 'required|in:vendor,seller,buyer',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'features' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'max_properties' => 'nullable|integer|min:0',
            'max_services' => 'nullable|integer|min:0',
            'max_property_purchases' => 'nullable|integer|min:0',
            'max_service_purchases' => 'nullable|integer|min:0',
        ]);

        $features = collect(explode(',', $validated['features'] ?? ''))
            ->map(fn ($feature) => trim($feature))
            ->filter()
            ->values()
            ->all();

        $validated['features'] = $features;
        $validated['interval'] = 'month';
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_free'] = (float) $validated['price'] === 0.0;
        $validated['max_properties'] = (int) ($validated['max_properties'] ?? 0);
        $validated['max_services'] = (int) ($validated['max_services'] ?? 0);
        $validated['max_property_purchases'] = (int) ($validated['max_property_purchases'] ?? 0);
        $validated['max_service_purchases'] = (int) ($validated['max_service_purchases'] ?? 0);

        return $validated;
    }
}
