<?php

namespace App\Http\Controllers\ModulPerencanaan;

use App\Http\Controllers\Controller;
use App\Models\ModelUser;
use App\Models\ModulPerencanaan\PerencanaanDelegasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DelegasiController extends Controller
{
    /**
     * Daftar delegasi.
     * Route hanya dapat diakses Admin Full.
     */
    public function index()
    {
        $operator = ModelUser::query()
            ->where('user_role', 'Operator')
            ->orderBy('user_uid')
            ->get();

        $delegasi = PerencanaanDelegasi::with([
                'operator',
                'pemberiDelegasi'
            ])
            ->latest('created_at')
            ->paginate(15);

        return view('ModulPerencanaan.delegasi.index', compact(
            'operator',
            'delegasi'
        ));
    }

    /**
     * Memberikan delegasi baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'saplarin_perencanaan_delegasi_user_id' => [
                'required',
                'integer'
            ],

            'saplarin_perencanaan_delegasi_sub_kegiatan_uid' => [
                'required',
                'string',
                'max:100'
            ],

            'saplarin_perencanaan_delegasi_nama_sub_kegiatan' => [
                'required',
                'string',
                'max:255'
            ],

            'saplarin_perencanaan_delegasi_catatan' => [
                'nullable',
                'string',
                'max:2000'
            ],

            'saplarin_perencanaan_delegasi_tanggal_mulai' => [
                'nullable',
                'date'
            ],

            'saplarin_perencanaan_delegasi_tanggal_selesai' => [
                'nullable',
                'date',
                'after_or_equal:saplarin_perencanaan_delegasi_tanggal_mulai'
            ],
        ]);

        $operator = ModelUser::query()
            ->where('user_id', $validated['saplarin_perencanaan_delegasi_user_id'])
            ->where('user_role', 'Operator')
            ->first();

        if (!$operator) {
            return back()
                ->withInput()
                ->withErrors([
                    'saplarin_perencanaan_delegasi_user_id'
                    => 'Pengguna bukan Operator SAPLARIN.'
                ]);
        }

        $duplikat = PerencanaanDelegasi::query()
            ->where(
                'saplarin_perencanaan_delegasi_user_id',
                $operator->user_id
            )
            ->where(
                'saplarin_perencanaan_delegasi_sub_kegiatan_uid',
                $validated['saplarin_perencanaan_delegasi_sub_kegiatan_uid']
            )
            ->where('saplarin_perencanaan_delegasi_status', 'aktif')
            ->exists();

        if ($duplikat) {
            return back()
                ->withInput()
                ->withErrors([
                    'saplarin_perencanaan_delegasi_sub_kegiatan_uid'
                    => 'Subkegiatan ini sudah didelegasikan kepada operator tersebut.'
                ]);
        }

        DB::transaction(function () use ($validated, $operator) {
            PerencanaanDelegasi::create([
                'saplarin_perencanaan_delegasi_user_id' => $operator->user_id,

                'saplarin_perencanaan_delegasi_sub_kegiatan_uid'
                    => $validated['saplarin_perencanaan_delegasi_sub_kegiatan_uid'],

                'saplarin_perencanaan_delegasi_nama_sub_kegiatan'
                    => $validated['saplarin_perencanaan_delegasi_nama_sub_kegiatan'],

                'saplarin_perencanaan_delegasi_delegated_by'
                    => auth()->user()->user_id,

                'saplarin_perencanaan_delegasi_catatan'
                    => $validated['saplarin_perencanaan_delegasi_catatan'] ?? null,

                'saplarin_perencanaan_delegasi_tanggal_mulai'
                    => $validated['saplarin_perencanaan_delegasi_tanggal_mulai'] ?? null,

                'saplarin_perencanaan_delegasi_tanggal_selesai'
                    => $validated['saplarin_perencanaan_delegasi_tanggal_selesai'] ?? null,

                'saplarin_perencanaan_delegasi_status' => 'aktif',
            ]);
        });

        return redirect()
            ->route('perencanaan.delegasi.index')
            ->with('success', 'Delegasi berhasil diberikan.');
    }

    /**
     * Mencabut delegasi.
     */
    public function revoke($id)
    {
        $delegasi = PerencanaanDelegasi::findOrFail($id);

        $delegasi->update([
            'saplarin_perencanaan_delegasi_status' => 'dicabut',
        ]);

        return back()->with('success', 'Delegasi berhasil dicabut.');
    }

    /**
     * Daftar tugas operator.
     */
    public function tugasSaya()
    {
        $delegasi = PerencanaanDelegasi::aktif()
            ->where(
                'saplarin_perencanaan_delegasi_user_id',
                auth()->user()->user_id
            )
            ->latest('created_at')
            ->get();

        return view('ModulPerencanaan.delegasi.tugas-saya', compact(
            'delegasi'
        ));
    }

    /**
     * Detail tugas operator.
     */
    public function detailTugas($id)
    {
        $item = PerencanaanDelegasi::aktif()
            ->where(
                'saplarin_perencanaan_delegasi_user_id',
                auth()->user()->user_id
            )
            ->findOrFail($id);

        return view('ModulPerencanaan.delegasi.detail-tugas', compact(
            'item'
        ));
    }
}