<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class CrudAkunController extends Controller
{
    /**
     * Menampilkan daftar akun pengguna.
     */
    public function index(Request $request)
    {
        $search = $request->input('q');
        $role = $request->input('role');

        $query = User::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role) {
            $query->where('role', $role);
        }

        $users = $query->latest()
            ->paginate(10)
            ->withQueryString();

        $total = User::count();
        $totalAdmin = User::where('role', User::ROLE_ADMIN)->count();
        $totalActive = User::where('is_active', true)->count();
        $totalOnline = User::online()->count();

        return view('admin.crud_akun.index_akun', compact(
            'users',
            'search',
            'role',
            'total',
            'totalAdmin',
            'totalActive',
            'totalOnline'
        ));
    }

    /** Status online/offline terbaru (JSON), dipanggil berkala oleh halaman daftar akun. */
    public function status(Request $request)
    {
        $ids = collect(explode(',', (string) $request->query('ids')))
            ->filter(fn ($id) => ctype_digit($id))
            ->take(100);

        $users = User::whereIn('id', $ids)->get(['id', 'last_seen_at', 'logged_out_at']);

        return response()->json([
            'online_total' => User::online()->count(),
            'users' => $users->mapWithKeys(fn (User $u) => [
                $u->id => [
                    'online' => $u->isOnline(),
                    'label' => $u->presence_label,
                    'detail' => $u->presence_detail,
                ],
            ]),
        ]);
    }

    public function create()
    {
        return view('admin.crud_akun.create_akun');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'is_active' => ['required', 'boolean'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        if ($request->hasFile('avatar')) {
            $validated['avatar'] = Storage::disk('avatars')->putFile('', $request->file('avatar'));
        }

        User::create($validated);

        return redirect()->route('admin.crud_akun.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        $total = User::count();
        $totalAdmin = User::where('role', User::ROLE_ADMIN)->count();
        $totalActive = User::where('is_active', true)->count();

        return view('admin.crud_akun.edit_akun', compact('user', 'total', 'totalAdmin', 'totalActive'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'is_active' => ['required', 'boolean'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        if ($request->hasFile('avatar')) {
            $avatarPath = Storage::disk('avatars')->putFile('', $request->file('avatar'));
            if ($user->avatar) {
                Storage::disk('avatars')->delete($user->avatar);
            }
            $validated['avatar'] = $avatarPath;
        } else {
            unset($validated['avatar']);
        }

        $user->update($validated);

        return redirect()->route('admin.crud_akun.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->is(auth()->user())) {
            return redirect()->route('admin.crud_akun.index')->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->avatar) {
            Storage::disk('avatars')->delete($user->avatar);
        }

        $user->delete();

        return redirect()->route('admin.crud_akun.index')->with('success', 'Pengguna berhasil dihapus.');
    }
}