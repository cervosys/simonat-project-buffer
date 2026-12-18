<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    /**
     * Menampilkan daftar device khusus untuk pembudidaya yang sedang login.
     */
    public function index(Request $request)
    {
        // Otomatis tandai mati (0) jika alat tidak mengirim data > 2 menit
        Device::where('status', 1)
            ->where('updated_at', '<', now()->subMinutes(2))
            ->update(['status' => 0]);

        // Filter device yang HANYA dimiliki oleh pembudidaya yang sedang login
        $query = Device::where('user_id', auth()->id());

        // Fitur Pencarian (Cari berdasarkan Nama Device, Kode, atau Lokasi)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('device_code', 'like', "%{$search}%")
                  ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        // Filter Status Device (jika ada)
        if ($request->filled('status') && $request->status !== 'semua') {
            $query->where('status', $request->status);
        }

        $devices = $query->latest()->paginate(10)->withQueryString();

        // Ringkasan Statistik Device milik pembudidaya ini saja
        $totalDevice = Device::where('user_id', auth()->id())->count();
        $deviceHidup = Device::where('user_id', auth()->id())->where('status', 1)->count();
        $deviceMati  = Device::where('user_id', auth()->id())->where('status', 0)->count();

        return view('pengguna.device', compact(
            'devices',
            'totalDevice',
            'deviceHidup',
            'deviceMati'
        ));
    }
}