@extends('layouts.org-dashboard')

@section('title', 'Create Marketplace Package')
@section('page_title')
<div class="flex items-center gap-2">
    <a href="{{ route('org.marketplace-packages.index', ['tenant' => $tenant->id]) }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/20 backdrop-blur-sm border border-white/30 text-white hover:bg-white hover:text-primary transition-all">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
    </a>
    <span class="font-semibold text-white text-sm">Create Package</span>
</div>
@endsection

@section('content')
<div class="max-w-4xl mx-auto pb-6">
    @if($errors->any())
        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">
            <div class="flex items-center gap-2 font-semibold mb-2">
                <i data-lucide="alert-octagon" class="w-4 h-4"></i>
                Configuration Errors
            </div>
            <ul class="space-y-1 ml-6">
                @foreach($errors->all() as $error)
                    <li class="text-xs">— {{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <form action="{{ route('org.marketplace-packages.store', ['tenant' => $tenant->id]) }}" method="POST">
            @csrf

            <!-- Package Details -->
            <div class="p-4 border-b border-slate-100">
                <h4 class="text-sm font-bold text-secondary mb-4 flex items-center gap-2">
                    <div class="w-6 h-6 bg-primary/10 rounded-lg flex items-center justify-center">
                        <i data-lucide="package" class="w-3.5 h-3.5 text-primary"></i>
                    </div>
                    Package Details
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-slate-600">Package Name</label>
                        <input type="text" name="name" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-medium text-secondary placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/10" placeholder="e.g. Premium Seller" value="{{ old('name') }}" required>
                    </div>
                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-slate-600">User Role</label>
                        <select name="role" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-medium text-secondary focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/10" required>
                            <option value="seller" @selected(old('role') === 'seller')>Seller</option>
                            <option value="vendor" @selected(old('role') === 'vendor')>Vendor</option>
                            <option value="buyer" @selected(old('role') === 'buyer')>Buyer</option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-slate-600">Monthly Price (AED)</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-medium">AED</span>
                            <input type="number" step="0.01" min="0" name="price" class="w-full pl-12 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-medium text-secondary placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/10" placeholder="0.00" value="{{ old('price', 0) }}" required>
                        </div>
                    </div>
                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-slate-600">Billing Cycle</label>
                        <div class="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-lg text-sm font-medium text-slate-500 flex items-center gap-2">
                            <i data-lucide="calendar" class="w-4 h-4"></i>
                            Monthly
                        </div>
                    </div>
                </div>
            </div>

            <!-- Usage Limits -->
            <div class="p-4 border-b border-slate-100 bg-slate-50/50">
                <h4 class="text-sm font-bold text-secondary mb-4 flex items-center gap-2">
                    <div class="w-6 h-6 bg-primary/10 rounded-lg flex items-center justify-center">
                        <i data-lucide="layers" class="w-3.5 h-3.5 text-primary"></i>
                    </div>
                    Usage Limits
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1" id="property_limit_container">
                        <label class="block text-xs font-semibold text-slate-600">Property Limit</label>
                        <input type="number" min="0" name="max_properties" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm font-medium text-secondary placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/10" placeholder="0" value="{{ old('max_properties', 0) }}">
                        <p class="text-[10px] text-slate-400 mt-1">Enter 0 for unlimited</p>
                    </div>
                    <div class="space-y-1" id="service_limit_container">
                        <label class="block text-xs font-semibold text-slate-600">Service Limit</label>
                        <input type="number" min="0" name="max_services" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm font-medium text-secondary placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/10" placeholder="0" value="{{ old('max_services', 0) }}">
                        <p class="text-[10px] text-slate-400 mt-1">Enter 0 for unlimited</p>
                    </div>
                    <div class="space-y-1" id="property_purchase_container">
                        <label class="block text-xs font-semibold text-slate-600">Max Property Purchases</label>
                        <input type="number" min="0" name="max_property_purchases" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm font-medium text-secondary placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/10" placeholder="0" value="{{ old('max_property_purchases', 0) }}">
                        <p class="text-[10px] text-slate-400 mt-1">Enter 0 for unlimited</p>
                    </div>
                    <div class="space-y-1" id="service_purchase_container">
                        <label class="block text-xs font-semibold text-slate-600">Max Service Purchases</label>
                        <input type="number" min="0" name="max_service_purchases" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm font-medium text-secondary placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/10" placeholder="0" value="{{ old('max_service_purchases', 0) }}">
                        <p class="text-[10px] text-slate-400 mt-1">Enter 0 for unlimited</p>
                    </div>
                </div>
            </div>

            <!-- Additional Info -->
            <div class="p-4 border-b border-slate-100">
                <h4 class="text-sm font-bold text-secondary mb-4 flex items-center gap-2">
                    <div class="w-6 h-6 bg-primary/10 rounded-lg flex items-center justify-center">
                        <i data-lucide="file-text" class="w-3.5 h-3.5 text-primary"></i>
                    </div>
                    Additional Info
                </h4>
                <div class="space-y-4">
                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-slate-600">Description</label>
                        <textarea name="description" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-medium text-secondary placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/10 resize-none" placeholder="Describe this package...">{{ old('description') }}</textarea>
                    </div>
                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-slate-600">Features</label>
                        <input type="text" name="features" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm font-medium text-secondary placeholder-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/10" placeholder="Priority support, Featured placement" value="{{ old('features') }}">
                        <p class="text-[10px] text-slate-400 mt-1">Separate with comma</p>
                    </div>
                </div>
            </div>

            <!-- Active Toggle -->
            <div class="p-4 bg-slate-50/50">
                <label class="flex items-center justify-between p-3 bg-white rounded-lg border border-slate-200 cursor-pointer hover:border-primary/30 transition-colors">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-emerald-100 rounded-lg flex items-center justify-center">
                            <i data-lucide="toggle-right" class="w-4 h-4 text-emerald-600"></i>
                        </div>
                        <span class="text-sm font-semibold text-secondary">Active</span>
                    </div>
                    <div class="relative">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="sr-only peer">
                        <div class="w-10 h-6 bg-slate-200 rounded-full peer-checked:bg-primary transition-colors"></div>
                        <div class="absolute left-0.5 top-0.5 w-5 h-5 bg-white rounded-full peer-checked:translate-x-4 transition-transform shadow"></div>
                    </div>
                </label>
            </div>

            <!-- Submit -->
            <div class="p-4 border-t border-slate-100">
                <div class="flex gap-3">
                    <a href="{{ route('org.marketplace-packages.index', ['tenant' => $tenant->id]) }}" class="flex-1 flex items-center justify-center gap-2 px-4 py-2.5 bg-slate-100 text-slate-600 text-sm font-semibold rounded-lg hover:bg-slate-200 transition-colors">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                        Cancel
                    </a>
                    <button type="submit" class="flex-1 flex items-center justify-center gap-2 px-4 py-2.5 bg-primary text-white text-sm font-semibold rounded-lg hover:bg-primary-dark transition-colors">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        Save Package
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    lucide.createIcons();

    document.addEventListener('DOMContentLoaded', function() {
        const roleSelect = document.querySelector('select[name="role"]');
        const propertyLimit = document.getElementById('property_limit_container');
        const serviceLimit = document.getElementById('service_limit_container');
        const propertyPurchase = document.getElementById('property_purchase_container');
        const servicePurchase = document.getElementById('service_purchase_container');

        function toggleFields() {
            const role = roleSelect.value;
            
            // Hide all first
            propertyLimit.classList.add('hidden');
            serviceLimit.classList.add('hidden');
            propertyPurchase.classList.add('hidden');
            servicePurchase.classList.add('hidden');

            if (role === 'seller') {
                propertyLimit.classList.remove('hidden');
            } else if (role === 'vendor') {
                serviceLimit.classList.remove('hidden');
            } else if (role === 'buyer') {
                propertyPurchase.classList.remove('hidden');
                servicePurchase.classList.remove('hidden');
            }
        }

        roleSelect.addEventListener('change', toggleFields);
        toggleFields(); // Initial call
    });
</script>
@endsection