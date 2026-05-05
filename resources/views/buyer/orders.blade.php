@php
    $displayName = $user->name;
    $profileInitials = \Illuminate\Support\Str::of($displayName)
        ->explode(' ')
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->implode('');
@endphp

@extends('layouts.tenant-dashboard')

@section('title', $tenantId . ' Orders')
@section('role_label', 'Buyer')
@section('tenant_summary', 'View your order history')
@section('hero_eyebrow', 'Purchases')
@section('hero_title', 'My Orders')
@section('hero_description', 'Track and manage your order history.')

@section('sidebar_nav')
    @include('buyer.partials.sidebar')
@endsection

@section('content')
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <div class="p-5 border-b border-gray-100">
            <h2 class="text-lg font-bold text-gray-900">Order History</h2>
            <p class="text-sm text-gray-500 mt-1">Showing {{ $orders->count() }} of {{ $orders->total() }} orders</p>
        </div>

        @if($orders->isEmpty())
        <div class="p-12 text-center">
            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i data-lucide="shopping-bag" class="w-8 h-8 text-gray-400"></i>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">No orders yet</h3>
            <p class="text-gray-500">You haven't placed any orders yet.</p>
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th class="px-5 py-4">Order #</th>
                        <th class="px-5 py-4">Items</th>
                        <th class="px-5 py-4">Total</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4">Payment</th>
                        <th class="px-5 py-4">Date</th>
                        <th class="px-5 py-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($orders as $order)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-5 py-4 font-medium text-gray-900">{{ $order->order_number }}</td>
                        <td class="px-5 py-4 text-gray-600">{{ $order->items->count() }} item{{ $order->items->count() !== 1 ? 's' : '' }}</td>
                        <td class="px-5 py-4 font-semibold text-gray-900">${{ number_format($order->total_amount, 2) }}</td>
                        <td class="px-5 py-4">
                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium {{ $order->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : ($order->status === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">
                                {{ $order->status }}
                            </span>
                        </td>
                        <td class="px-5 py-4">
                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium {{ $order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($order->payment_status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">
                                {{ $order->payment_status }}
                            </span>
                        </td>
                        <td class="px-5 py-4 text-gray-500">{{ $order->created_at->format('M d, Y') }}</td>
                        <td class="px-5 py-4">
                            <button class="px-3 py-1.5 bg-white hover:bg-gray-50 text-gray-700 text-sm font-medium rounded-lg border border-gray-200 hover:border-gray-300 transition-all">View</button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        
        <div class="p-4 border-t border-gray-100">
            {{ $orders->appends(request()->query())->links() }}
        </div>
        @endif
    </div>
@endsection