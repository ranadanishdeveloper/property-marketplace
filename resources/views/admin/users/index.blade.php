@extends('layouts.admin')

@section('title', 'Users Management')
@section('page_title', 'All Platform Users')

@section('content')
<div class="space-y-6">
    <!-- Search Bar -->
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200">
        <form action="{{ route('admin.users.index') }}" method="GET" class="flex flex-col lg:flex-row gap-4 items-center">
            <div class="relative flex-1 w-full">
                <div class="absolute left-4 top-1/2 -translate-y-1/2 text-primary">
                    <i data-lucide="search" class="w-5 h-5"></i>
                </div>
                <input 
                    type="text" 
                    name="search" 
                    class="w-full pl-12 pr-10 py-3.5 bg-surface border-2 border-slate-200 rounded-xl text-secondary font-medium placeholder:text-slate-400 focus:outline-none focus:border-primary focus:bg-white transition-all duration-200"
                    placeholder="Search users by name or email..." 
                    value="{{ request('search') }}"
                >
                @if(request('search'))
                <a href="{{ route('admin.users.index') }}" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-danger transition-colors">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </a>
                @endif
            </div>
            <button type="submit" class="px-8 py-3.5 bg-gradient-to-r from-primary to-primary-dark text-white font-bold rounded-xl shadow-lg shadow-primary/25 hover:shadow-xl hover:shadow-primary/30 hover:-translate-y-0.5 transition-all duration-300 whitespace-nowrap">
                <span>Search</span>
            </button>
        </form>
        
        <!-- Stats -->
        <div class="mt-4 flex items-center gap-3">
            <span class="inline-flex items-center gap-2 px-4 py-2 bg-primary/10 text-primary rounded-lg text-sm font-semibold">
                <i data-lucide="users" class="w-4 h-4"></i>
                {{ $users->total() }} Users
            </span>
        </div>
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-surface border-b border-slate-200">
                        <th class="px-6 py-4 text-left text-xs font-extrabold text-slate-500 uppercase tracking-wider">User</th>
                        <th class="px-6 py-4 text-left text-xs font-extrabold text-slate-500 uppercase tracking-wider">Account Type</th>
                        <th class="px-6 py-4 text-left text-xs font-extrabold text-slate-500 uppercase tracking-wider">Verification</th>
                        <th class="px-6 py-4 text-left text-xs font-extrabold text-slate-500 uppercase tracking-wider">Organizations</th>
                        <th class="px-6 py-4 text-left text-xs font-extrabold text-slate-500 uppercase tracking-wider">Joined</th>
                        <th class="px-6 py-4 text-left text-xs font-extrabold text-slate-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $u)
                    <tr class="hover:bg-surface/30 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-primary to-primary-dark flex items-center justify-center text-white font-bold text-sm shadow-md">
                                    {{ strtoupper(substr($u->name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="font-semibold text-secondary">{{ $u->name }}</div>
                                    <div class="text-sm text-slate-500">{{ $u->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            @if($u->is_super_admin)
                                <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold bg-danger/10 text-danger">
                                    Super Admin
                                </span>
                            @elseif($u->ownedTenants()->count() > 0)
                                <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold bg-primary/10 text-primary">
                                    Organization Admin
                                </span>
                            @else
                                <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-200 text-slate-600">
                                    Member
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if($u->email_verified_at)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-100 text-emerald-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Verified
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-100 text-amber-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    Unverified
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <span class="font-semibold text-secondary">{{ $u->ownedTenants()->count() }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="text-sm text-slate-500">{{ $u->created_at->format('M d, Y') }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <a href="{{ route('admin.users.show', $u->id) }}" class="inline-flex items-center gap-2 px-4 py-2 bg-primary/10 text-primary rounded-lg text-sm font-semibold hover:bg-primary hover:text-white transition-all duration-200">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                                View
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-16 text-center">
                            <div class="flex flex-col items-center gap-3">
                                <div class="w-16 h-16 rounded-full bg-surface flex items-center justify-center">
                                    <i data-lucide="users" class="w-8 h-8 text-slate-400"></i>
                                </div>
                                <p class="text-slate-500 font-medium">No users found matching your search.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($users->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 bg-surface/30">
            {{ $users->links() }}
        </div>
        @endif
    </div>
</div>
@endsection