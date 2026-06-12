<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\GroqAIService;
use App\Services\FileExtractionService;

class AIController extends Controller
{
    public function __construct(
        protected GroqAIService        $groq,
        protected FileExtractionService $extractor
    ) {}

    // ──────────────────────────────────────────────────────────────
    // GENERATE SOAL (form submit)
    // ──────────────────────────────────────────────────────────────

    public function generateSoal(Request $request)
    {
        $request->validate([
            'file_materi'        => 'required|file|mimes:pdf,ppt,pptx,jpg,jpeg,png|max:51200',
            'jenis_soal'         => 'required|array|min:1',
            'jenis_soal.*'       => 'string|in:pilihan_ganda,benar_salah,essay',
            'jumlah_soal'        => 'nullable|integer|min:1|max:20',
            'tingkat_kesulitan'  => 'nullable|string|in:mudah,sedang,sulit',
            'perintah_tambahan'  => 'nullable|string|max:500',
        ], [
            'file_materi.required' => 'File materi wajib diupload.',
            'file_materi.mimes'    => 'Format tidak didukung. Gunakan: PDF, PPT, PPTX, JPG, atau PNG.',
            'file_materi.max'      => 'Ukuran file maksimal 50 MB.',
            'jenis_soal.required'  => 'Pilih minimal satu jenis soal.',
        ]);

        try {
            $file      = $request->file('file_materi');
            $jumlah    = (int) $request->input('jumlah_soal', 5);
            $kesulitan = $request->input('tingkat_kesulitan', 'sedang');
            $instruksi = trim($request->input('perintah_tambahan', ''));
            $jenis     = $request->input('jenis_soal');

            // Ekstrak konten file
            $content = $this->extractor->extract($file);

            // Generate soal
            if (str_starts_with($content, '[IMAGE_BASE64:')) {
                preg_match('/\[IMAGE_BASE64:(.+?):(.+)\]/s', $content, $m);
                $soalList = $this->groq->generateFromImage($m[1], $m[2], $jenis, $jumlah, $kesulitan, $instruksi);
            } else {
                if (empty(trim($content))) {
                    return back()->with('error', 'File tidak mengandung teks yang dapat dibaca.');
                }
                $soalList = $this->groq->generateFromText($content, $jenis, $jumlah, $kesulitan, $instruksi);
            }

            // Simpan materi di session untuk regenerate
            session()->put('material_content', $content);
            session()->put('last_kesulitan',   $kesulitan);

            return back()->with([
                'soal_json'  => $soalList,
                'file_name'  => $file->getClientOriginalName(),
                'file_type'  => strtolower($file->getClientOriginalExtension()),
                'file_size'  => round($file->getSize() / 1024, 1) . ' KB',
                'kesulitan'  => $kesulitan,
                'jenis_soal' => $jenis,
            ]);

        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Generate Soal Error', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    // ──────────────────────────────────────────────────────────────
    // REGENERATE SINGLE SOAL (AJAX)
    // ──────────────────────────────────────────────────────────────

    public function regenerateSoal(Request $request)
    {
        $request->validate([
            'jenis'           => 'required|string|in:pilihan_ganda,benar_salah,essay',
            'pertanyaan_lama' => 'nullable|string|max:1000',
        ]);

        $materialContent = session('material_content');
        $kesulitan       = session('last_kesulitan', 'sedang');

        if (!$materialContent) {
            return response()->json([
                'error' => 'Sesi materi tidak ditemukan. Silakan generate ulang semua soal terlebih dahulu.',
            ], 422);
        }

        // Image content tidak bisa di-regenerate per soal (tidak ada teks)
        if (str_starts_with($materialContent, '[IMAGE_BASE64:')) {
            return response()->json([
                'error' => 'Regenerate per soal tidak tersedia untuk file gambar.',
            ], 422);
        }

        try {
            $soal = $this->groq->regenerateSingle(
                $materialContent,
                $request->input('jenis'),
                $kesulitan,
                $request->input('pertanyaan_lama', '')
            );

            return response()->json(['soal' => $soal]);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
