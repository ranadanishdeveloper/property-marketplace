<?php

namespace App\Http\Controllers;

use App\Mail\UserInvitationMail;
use App\Models\Role;
use App\Models\TenantUserInvitation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class InvitationController extends Controller
{
    public function invite(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'role' => 'required|in:vendor,seller,buyer',
        ]);

        $invitedBy = $request->user()->id;

        $existingUser = User::where('email', $validated['email'])->first();
        if ($existingUser) {
            return response()->json(['message' => 'User already exists in organization.'], 400);
        }

        $invitation = TenantUserInvitation::createForEmail(
            $validated['email'],
            $validated['role'],
            $invitedBy
        );

        try {
            Mail::to($validated['email'])->send(new UserInvitationMail($invitation));
        } catch (\Exception $e) {
        }

        return response()->json(['message' => 'Invitation sent successfully.']);
    }

    public function accept(Request $request, string $token)
    {
        $invitation = TenantUserInvitation::where('token', $token)->first();

        if (! $invitation || ! $invitation->isValid()) {
            return response()->json(['message' => 'Invalid or expired invitation.'], 400);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'password' => 'required|min:6',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $invitation->email,
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
        ]);

        $role = Role::where('slug', $invitation->role)->first();
        if ($role) {
            $user->roles()->attach($role->id);
        }

        $invitation->update(['status' => 'accepted']);

        return response()->json(['message' => 'User registered successfully.']);
    }

    public function list(Request $request)
    {
        $invitations = TenantUserInvitation::where('status', 'pending')->get();

        return response()->json($invitations);
    }

    public function cancel(Request $request, int $id)
    {
        $invitation = TenantUserInvitation::find($id);
        if (! $invitation) {
            return response()->json(['message' => 'Invitation not found.'], 404);
        }

        $invitation->delete();

        return response()->json(['message' => 'Invitation cancelled.']);
    }
}
