<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderByDesc('is_admin')->orderBy('name')->get();

        return view('users.index', [
            'users' => $users,
            'modules' => User::MODULES,
            'actions' => User::ACTIONS,
            'scopes' => User::SCOPES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'email_verified_at' => now(),
            // مستخدم جديد بلا أي صلاحية لحد ما الأدمن يحددها
            'is_admin' => false,
            'permissions' => null,
            'records_scope' => 'none',
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', 'تم إنشاء المستخدم ' . $user->name . '. حدّد صلاحياته من الجدول تحت.');
    }

    public function updatePermissions(Request $request, User $user)
    {
        $data = $request->validate([
            'is_admin' => 'nullable|boolean',
            'records_scope' => ['required', Rule::in(array_keys(User::SCOPES))],
        ]);

        $wantsAdmin = (bool) ($data['is_admin'] ?? false);

        if ($user->id === $request->user()->id && ! $wantsAdmin) {
            return back()->with('error', 'مش ممكن تشيل صلاحية المدير عن حسابك أنت.');
        }

        $permissions = [];

        foreach ($request->input('permissions', []) as $module => $actions) {
            if (! array_key_exists($module, User::MODULES)) {
                continue;
            }

            foreach ((array) $actions as $action => $value) {
                if (array_key_exists($action, User::ACTIONS) && $value) {
                    $permissions[$module][$action] = true;
                }
            }
        }

        $user->update([
            'is_admin' => $wantsAdmin,
            'permissions' => $permissions ?: null,
            'records_scope' => $data['records_scope'],
        ]);

        return back()->with('success', 'تم تحديث صلاحيات ' . $user->name . '.');
    }
}
