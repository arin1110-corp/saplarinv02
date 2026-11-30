<?php namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\ModelUser;

class PerencanaanRole
{
    public function handle(Request $request, Closure $next)
    {
        if (!session('logged_in') || !session('pegawai_id')) {
            return redirect('/')->with('error', 'Sesi Anda telah berakhir. Silakan login kembali.');
        }

        // Role yang sedang dipilih pada sistem SAPLARIN
        $activeRole = session('active_role');

        // Modul Perencanaan hanya untuk Admin Full dan Operator
        if (!in_array($activeRole, ['Admin Full', 'Operator'], true)) {
            abort(403, 'Anda tidak memiliki akses ke Modul Perencanaan.');
        }

        // Ambil akun berdasarkan UID pegawai dan role aktif
        $akun = ModelUser::where('user_uid', session('pegawai_id'))
            ->get()
            ->first(function ($item) use ($activeRole) {
                $roleDatabase = $item->user_role;

                // Menyamakan role lama "Admin" dengan "Admin Full"
                if ($roleDatabase === 'Admin') {
                    $roleDatabase = 'Admin Full';
                }

                return $roleDatabase === $activeRole;
            });

        if (!$akun) {
            abort(403, 'Akun dengan role aktif tidak ditemukan.');
        }

        // Simpan identitas akun SAPLARIN yang sedang digunakan
        session([
            'perencanaan_user_id' => $akun->user_id,
            'perencanaan_user_uid' => $akun->user_uid,
            'perencanaan_role' => $activeRole,
            'perencanaan_nama' => session('pegawai_nama'),
        ]);

        return $next($request);
    }
}