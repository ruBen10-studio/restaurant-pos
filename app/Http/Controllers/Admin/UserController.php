<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', [
            'users' => User::with('role')->orderBy('name')->get(),
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'role_id' => $validated['role_id'],
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        ActivityLog::record('user.created', $user, ['email' => $user->email, 'role_id' => $user->role_id]);

        return back()->with('success', "Staff account \"{$user->name}\" created.");
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isActive = $request->boolean('is_active');
        if ($user->id === auth()->id() && ! $isActive) {
            return back()->withErrors(['user' => 'You cannot deactivate your own active account.']);
        }

        $user->update([
            'role_id' => $validated['role_id'],
            'is_active' => $isActive,
        ]);

        ActivityLog::record('user.updated', $user, ['role_id' => $user->role_id, 'is_active' => $user->is_active]);

        return back()->with('success', "Updated staff account \"{$user->name}\".");
    }
}
