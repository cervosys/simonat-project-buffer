<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CrudDeviceController extends Controller
{
    /**
     * Menampilkan daftar device.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $query = Device::with('user');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('device_code', 'like', "%{$search}%")
                  ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        if ($status !== null && $status !== 'semua') {
            $query->where('status', $status);
        }

        $devices = $query->latest()->paginate(10)->withQueryString();

        $totalDevice = Device::count();
        $deviceHidup = Device::where('status', 1)->count();
        $deviceMati  = Device::where('status', 0)->count();

        return view('admin.crud_device.index_device', compact(
            'devices',
            'totalDevice',
            'deviceHidup',
            'deviceMati'
        ));
    }

    /**
     * Form Tambah Device
     */
    public function create()
    {
        // Ambil data user agar opsi pembudidaya muncul
        $users = User::all();

        return view('admin.crud_device.create_device', compact('users'));
    }

    /**
     * Simpan Device Baru
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'               => ['required', 'string', 'max:255'],
            'device_code'        => ['required', 'string', 'max:255', 'unique:devices,device_code'],
            'device_label'       => ['nullable', 'string', 'max:255'],
            'user_id'            => ['nullable', 'exists:users,id'],
            'lokasi'             => ['required', 'string', 'max:255'],
            'status'             => ['required', 'boolean'],
            'kapasitas_maks_kg'  => ['required', 'numeric', 'min:0'],
            'stok_pakan_kg'      => ['nullable', 'numeric', 'min:0'],
        ]);

        Device::create($validated);

        return redirect()
            ->route('admin.crud_device.index')
            ->with('success', 'Device berhasil ditambahkan.');
    }

    /**
     * Form Edit Device
     */
    public function edit($id)
    {
        $device = Device::findOrFail($id);
        
        // Ambil data user agar opsi pembudidaya muncul
        $users = User::all();

        return view('admin.crud_device.edit_device', compact('device', 'users'));
    }

    /**
     * Perbarui Data Device
     */
    public function update(Request $request, $id)
    {
        $device = Device::findOrFail($id);

        $validated = $request->validate([
            'name'               => ['required', 'string', 'max:255'],
            'device_code'        => ['required', 'string', 'max:255', Rule::unique('devices', 'device_code')->ignore($device->id)],
            'device_label'       => ['nullable', 'string', 'max:255'],
            'user_id'            => ['nullable', 'exists:users,id'],
            'lokasi'             => ['required', 'string', 'max:255'],
            'status'             => ['required', 'boolean'],
            'kapasitas_maks_kg'  => ['required', 'numeric', 'min:0'],
            'stok_pakan_kg'      => ['nullable', 'numeric', 'min:0'],
        ]);

        $device->update($validated);

        return redirect()
            ->route('admin.crud_device.index')
            ->with('success', 'Data device berhasil diperbarui.');
    }

    /**
     * Hapus Device
     */
    public function destroy($id)
    {
        $device = Device::findOrFail($id);
        $device->delete();

        return redirect()
            ->route('admin.crud_device.index')
            ->with('success', 'Device berhasil dihapus.');
    }
}