<?php

namespace App\Http\Controllers\ModulPerencanaan;

use App\Http\Controllers\Controller;
use App\Models\ModulPerencanaan\RKA;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class RKAController extends Controller
{
    private function unitKerja(): array
    {
        return ['Dinas Kebudayaan', 'UPTD Museum Bali', 'UPTD Monumen Perjuangan Rakyat Bali', 'UPTD Taman Budaya'];
    }

    public function index(Request $request)
    {
        $query = RKA::query()->leftJoin('saplarin_sub_kegiatan', 'saplarin_sub_kegiatan.sub_kegiatan_id', '=', 'saplarin_perencanaan_rka.saplarin_perencanaan_rka_sub_kegiatan_id')->select('saplarin_perencanaan_rka.*', 'saplarin_sub_kegiatan.sub_kegiatan_kode', 'saplarin_sub_kegiatan.sub_kegiatan_nama');

        if ($request->filled('unit_kerja')) {
            $query->where('saplarin_perencanaan_rka_unit_kerja', $request->unit_kerja);
        }

        if ($request->filled('tahun')) {
            $query->where('saplarin_perencanaan_rka_tahun_anggaran', $request->tahun);
        }

        if ($request->filled('status')) {
            $query->where('saplarin_perencanaan_rka_status', $request->status);
        }

        $data = $query->orderByDesc('saplarin_perencanaan_rka_tahun_anggaran')->orderBy('saplarin_perencanaan_rka_unit_kerja')->orderBy('saplarin_perencanaan_rka_urutan_versi')->paginate(15)->withQueryString();

        return view('ModulPerencanaan.rka.index', [
            'data' => $data,
            'unitKerja' => $this->unitKerja(),
        ]);
    }

    public function show(string $uid)
    {
        $rka = RKA::with('detail')->where('saplarin_perencanaan_rka_uid', $uid)->firstOrFail();

        $subKegiatan = DB::table('saplarin_sub_kegiatan')->where('sub_kegiatan_id', $rka->saplarin_perencanaan_rka_sub_kegiatan_id)->first();

        return view('ModulPerencanaan.rka.show', compact('rka', 'subKegiatan'));
    }

    /**
     * Menyimpan koreksi hasil ekstraksi.
     * Hanya Admin Full melalui middleware perencanaan.admin.
     */
    public function updateDetail(Request $request, string $uid)
    {
        $rka = RKA::with('detail')->where('saplarin_perencanaan_rka_uid', $uid)->firstOrFail();

        if (in_array($rka->saplarin_perencanaan_rka_status, ['Terverifikasi', 'Ditolak'])) {
            return back()->with('error', 'RKA yang sudah diverifikasi atau ditolak tidak dapat dikoreksi.');
        }

        $validated = $request->validate([
            'detail' => 'required|array|min:1',
            'detail.*.id' => 'required|integer',
            'detail.*.kode_rekening' => 'nullable|string|max:100',
            'detail.*.uraian' => 'required|string|max:1000',
            'detail.*.jenis' => 'nullable|string|max:100',
            'detail.*.koefisien' => 'required|numeric|min:0',
            'detail.*.satuan' => 'nullable|string|max:100',
            'detail.*.volume' => 'required|numeric|min:0',
            'detail.*.harga' => 'required|numeric|min:0',
            'detail.*.ppn' => 'required|numeric|min:0|max:100',
            'detail.*.jumlah' => 'required|numeric|min:0',
            'detail.*.spesifikasi' => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($rka, $validated) {
            $detailIds = $rka->detail()->pluck('saplarin_perencanaan_rka_detail_id')->map(fn($id) => (int) $id)->all();

            $submittedIds = collect($validated['detail'])->pluck('id')->map(fn($id) => (int) $id)->all();

            if (count($submittedIds) !== count(array_unique($submittedIds)) || array_diff($submittedIds, $detailIds) || array_diff($detailIds, $submittedIds)) {
                throw ValidationException::withMessages([
                    'detail' => 'Data rincian tidak sesuai dengan RKA yang dipilih.',
                ]);
            }

            foreach ($validated['detail'] as $item) {
                $detail = $rka->detail()->where('saplarin_perencanaan_rka_detail_id', $item['id'])->firstOrFail();

                $detail
                    ->forceFill([
                        'saplarin_perencanaan_rka_detail_kode_rekening' => $item['kode_rekening'] ?? null,
                        'saplarin_perencanaan_rka_detail_uraian' => $item['uraian'],
                        'saplarin_perencanaan_rka_detail_jenis' => $item['jenis'] ?? null,
                        'saplarin_perencanaan_rka_detail_koefisien' => $item['koefisien'],
                        'saplarin_perencanaan_rka_detail_satuan' => $item['satuan'] ?? null,
                        'saplarin_perencanaan_rka_detail_volume' => $item['volume'],
                        'saplarin_perencanaan_rka_detail_harga' => $item['harga'],
                        'saplarin_perencanaan_rka_detail_ppn' => $item['ppn'],
                        'saplarin_perencanaan_rka_detail_jumlah' => $item['jumlah'],
                        'saplarin_perencanaan_rka_detail_spesifikasi' => $item['spesifikasi'] ?? null,
                    ])
                    ->save();
            }

            $total = $rka->detail()->where('saplarin_perencanaan_rka_detail_jenis', 'komponen')->sum('saplarin_perencanaan_rka_detail_jumlah');

            $rka->saplarin_perencanaan_rka_total_anggaran = $total;
            $rka->save();

            $rka->forceFill([
                'saplarin_perencanaan_rka_total_anggaran' => $total,
            ])->save();
        });

        return back()->with('success', 'Koreksi rincian RKA berhasil disimpan.');
    }

    /**
     * Meminta perbaikan RKA.
     */
    public function mintaPerbaikan(Request $request, string $uid)
    {
        $request->validate([
            'catatan_verifikasi' => 'required|string|min:5|max:2000',
        ]);

        $rka = RKA::where('saplarin_perencanaan_rka_uid', $uid)->firstOrFail();

        if (in_array($rka->saplarin_perencanaan_rka_status, ['Terverifikasi', 'Ditolak'])) {
            return back()->with('error', 'Status RKA tidak dapat diubah.');
        }

        $rka->forceFill([
            'saplarin_perencanaan_rka_status' => 'Perlu Perbaikan',
            'saplarin_perencanaan_rka_verifikator_id' => session('perencanaan_user_id'),
            'saplarin_perencanaan_rka_verifikator_uid' => session('pegawai_id'),
            'saplarin_perencanaan_rka_tanggal_verifikasi' => now(),
            'saplarin_perencanaan_rka_catatan_verifikasi' => $request->catatan_verifikasi,
        ])->save();

        return back()->with('success', 'RKA dikembalikan untuk perbaikan.');
    }

    /**
     * Verifikasi RKA.
     */
    public function verifikasi(Request $request, string $uid)
    {
        $request->validate([
            'catatan_verifikasi' => 'nullable|string|max:2000',
        ]);

        $rka = RKA::with('detail')->where('saplarin_perencanaan_rka_uid', $uid)->firstOrFail();

        if ($rka->detail->isEmpty()) {
            return back()->with('error', 'RKA belum memiliki rincian belanja.');
        }

        if (in_array($rka->saplarin_perencanaan_rka_status, ['Terverifikasi', 'Ditolak'])) {
            return back()->with('error', 'RKA sudah diproses dan tidak dapat diverifikasi kembali.');
        }

        $rka->forceFill([
            'saplarin_perencanaan_rka_status' => 'Terverifikasi',
            'saplarin_perencanaan_rka_verifikator_id' => session('perencanaan_user_id'),
            'saplarin_perencanaan_rka_verifikator_uid' => session('pegawai_id'),
            'saplarin_perencanaan_rka_tanggal_verifikasi' => now(),
            'saplarin_perencanaan_rka_catatan_verifikasi' => $request->catatan_verifikasi,
        ])->save();

        return back()->with('success', 'RKA berhasil diverifikasi dan dapat digunakan dalam perencanaan.');
    }

    /**
     * Menolak RKA.
     */
    public function tolak(Request $request, string $uid)
    {
        $request->validate([
            'catatan_verifikasi' => 'required|string|min:5|max:2000',
        ]);

        $rka = RKA::where('saplarin_perencanaan_rka_uid', $uid)->firstOrFail();

        if ($rka->saplarin_perencanaan_rka_status === 'Terverifikasi') {
            return back()->with('error', 'RKA yang sudah terverifikasi tidak dapat ditolak.');
        }

        $rka->forceFill([
            'saplarin_perencanaan_rka_status' => 'Ditolak',
            'saplarin_perencanaan_rka_verifikator_id' => session('perencanaan_user_id'),
            'saplarin_perencanaan_rka_verifikator_uid' => session('pegawai_id'),
            'saplarin_perencanaan_rka_tanggal_verifikasi' => now(),
            'saplarin_perencanaan_rka_catatan_verifikasi' => $request->catatan_verifikasi,
        ])->save();

        return back()->with('success', 'RKA berhasil ditolak.');
    }

    /**
     * File RKA berada di ArinDrive.
     */
    public function download(string $uid)
    {
        $rka = RKA::where('saplarin_perencanaan_rka_uid', $uid)->firstOrFail();

        $url = $rka->saplarin_perencanaan_rka_file_path;

        if (!$url) {
            abort(404, 'File PDF RKA tidak tersedia.');
        }

        return redirect()->away($url);
    }
}