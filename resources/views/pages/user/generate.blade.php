<x-layout.app_user title="Generate Soal AI" class="bg-[#0f0f1a]">
<main class="flex-1 flex flex-col min-h-screen overflow-hidden">

{{-- CUSTOM STYLES --}}
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap');

    .gen-page { font-family: 'Inter', sans-serif; background: #0f0f1a; min-height: 100vh; }
    .gen-page * { box-sizing: border-box; }

    /* Header */
    .gen-header { padding: 2rem 0 1.5rem; }
    .gen-header h1 { font-size: 2rem; font-weight: 800; background: linear-gradient(135deg, #a78bfa, #818cf8, #6366f1); -webkit-background-clip: text; -webkit-text-fill-color: transparent; letter-spacing: -0.5px; }
    .gen-header p { color: #64748b; font-size: 0.875rem; margin-top: 0.25rem; }

    /* Result Box */
    .result-box {
        flex: 1; background: linear-gradient(145deg, #1a1a2e, #16162a);
        border-radius: 24px; border: 1px solid rgba(99,102,241,0.15);
        padding: 2rem; overflow-y: auto; position: relative;
        min-height: 320px; max-height: calc(100vh - 380px);
        scrollbar-width: thin; scrollbar-color: #4f46e5 transparent;
    }
    .result-box::-webkit-scrollbar { width: 6px; }
    .result-box::-webkit-scrollbar-thumb { background: #4f46e5; border-radius: 10px; }

    /* Empty State */
    .empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; gap: 1rem; }
    .empty-icon { width: 80px; height: 80px; border-radius: 24px; background: linear-gradient(135deg, rgba(99,102,241,0.15), rgba(168,85,247,0.1)); display: flex; align-items: center; justify-content: center; }
    .empty-icon svg { width: 40px; height: 40px; color: #818cf8; }
    .empty-state h3 { color: #e2e8f0; font-weight: 700; font-size: 1.1rem; }
    .empty-state p { color: #475569; font-size: 0.85rem; max-width: 320px; text-align: center; line-height: 1.6; }

    /* Soal Result Styling */
    .soal-container { color: #e2e8f0; line-height: 1.8; font-size: 0.95rem; }
    .soal-item { background: rgba(99,102,241,0.06); border: 1px solid rgba(99,102,241,0.12); border-radius: 16px; padding: 1.25rem 1.5rem; margin-bottom: 1rem; transition: all 0.2s; }
    .soal-item:hover { border-color: rgba(99,102,241,0.3); background: rgba(99,102,241,0.1); }
    .soal-header { font-weight: 800; font-size: 1rem; color: #a78bfa; margin-bottom: 0.75rem; display: flex; align-items: center; gap: 0.5rem; }
    .soal-header::before { content: ''; width: 4px; height: 20px; background: linear-gradient(to bottom, #a78bfa, #6366f1); border-radius: 4px; }
    .pilihan-item { display: flex; align-items: baseline; gap: 0.75rem; padding: 0.4rem 0.75rem; margin: 0.25rem 0; border-radius: 10px; transition: background 0.15s; }
    .pilihan-item:hover { background: rgba(99,102,241,0.08); }
    .pilihan-label { font-weight: 700; color: #818cf8; min-width: 24px; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; background: rgba(99,102,241,0.15); border-radius: 6px; font-size: 0.8rem; flex-shrink: 0; }
    .pilihan-text { color: #cbd5e1; }
    .jawaban-benar { margin-top: 0.75rem; padding: 0.6rem 1rem; background: rgba(34,197,94,0.1); border: 1px solid rgba(34,197,94,0.2); border-radius: 10px; color: #4ade80; font-weight: 600; font-size: 0.9rem; }

    /* Error State */
    .error-box { background: rgba(239,68,68,0.08); border: 1px solid rgba(239,68,68,0.2); border-radius: 16px; padding: 1.25rem; color: #fca5a5; display: flex; align-items: center; gap: 0.75rem; }
    .error-box svg { width: 24px; height: 24px; color: #ef4444; flex-shrink: 0; }

    /* Action Bar (File Info) */
    .file-info-bar { display: flex; align-items: center; gap: 0.5rem; padding: 0.5rem 0; }
    .file-badge { display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.3rem 0.75rem; background: rgba(99,102,241,0.12); border: 1px solid rgba(99,102,241,0.2); border-radius: 8px; color: #a78bfa; font-size: 0.75rem; font-weight: 600; }

    /* Result Actions */
    .result-actions { display: flex; justify-content: flex-end; gap: 0.5rem; padding: 0.75rem 0 0; }
    .action-btn { display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.5rem 1rem; border-radius: 10px; font-size: 0.8rem; font-weight: 600; cursor: pointer; border: none; transition: all 0.2s; }
    .action-btn-copy { background: rgba(99,102,241,0.12); color: #a78bfa; border: 1px solid rgba(99,102,241,0.2); }
    .action-btn-copy:hover { background: rgba(99,102,241,0.25); }
    .action-btn-download { background: rgba(34,197,94,0.1); color: #4ade80; border: 1px solid rgba(34,197,94,0.2); }
    .action-btn-download:hover { background: rgba(34,197,94,0.2); }
    .action-btn svg { width: 16px; height: 16px; }

    /* Bottom Form */
    .form-section { padding: 1.25rem 0 0.5rem; }
    .form-grid { display: grid; grid-template-columns: auto 1fr auto; gap: 1rem; align-items: end; }

    /* Upload Area */
    .upload-area {
        display: flex; gap: 0.75rem; align-items: stretch;
    }
    .upload-box {
        background: linear-gradient(145deg, #1e1e35, #1a1a2e);
        border: 2px dashed rgba(99,102,241,0.25); border-radius: 16px;
        padding: 1rem 1.25rem; cursor: pointer; text-align: center;
        transition: all 0.3s; min-width: 130px; display: flex; flex-direction: column;
        align-items: center; justify-content: center; gap: 0.4rem; position: relative;
    }
    .upload-box:hover, .upload-box.active { border-color: #818cf8; background: rgba(99,102,241,0.08); }
    .upload-box.file-ready { border-color: #4ade80; border-style: solid; background: rgba(34,197,94,0.06); }
    .upload-box .upload-icon { width: 32px; height: 32px; color: #818cf8; transition: transform 0.3s; }
    .upload-box:hover .upload-icon { transform: translateY(-2px); }
    .upload-box.file-ready .upload-icon { color: #4ade80; }
    .upload-box .upload-label { font-size: 0.75rem; font-weight: 700; color: #a78bfa; }
    .upload-box.file-ready .upload-label { color: #4ade80; }
    .upload-box .upload-hint { font-size: 0.6rem; color: #475569; text-transform: uppercase; letter-spacing: 0.05em; }

    /* Jenis Soal Box */
    .jenis-box {
        background: linear-gradient(145deg, #1e1e35, #1a1a2e);
        border: 1px solid rgba(99,102,241,0.15); border-radius: 16px;
        padding: 0.75rem 1rem;
    }
    .jenis-title { font-size: 0.65rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 0.5rem; }
    .jenis-option { display: flex; align-items: center; gap: 0.5rem; padding: 0.3rem 0; cursor: pointer; font-size: 0.8rem; color: #94a3b8; font-weight: 500; transition: color 0.15s; }
    .jenis-option:hover { color: #e2e8f0; }
    .jenis-option input[type="checkbox"] { appearance: none; width: 16px; height: 16px; border: 2px solid rgba(99,102,241,0.3); border-radius: 4px; cursor: pointer; transition: all 0.2s; flex-shrink: 0; position: relative; }
    .jenis-option input[type="checkbox"]:checked { background: #6366f1; border-color: #6366f1; }
    .jenis-option input[type="checkbox"]:checked::after { content: '✓'; position: absolute; top: -1px; left: 2px; font-size: 11px; color: white; font-weight: 700; }

    /* Jumlah Soal */
    .jumlah-box {
        background: linear-gradient(145deg, #1e1e35, #1a1a2e);
        border: 1px solid rgba(99,102,241,0.15); border-radius: 16px;
        padding: 0.75rem 1rem; min-width: 80px; text-align: center;
    }
    .jumlah-box label { font-size: 0.65rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.1em; display: block; margin-bottom: 0.4rem; }
    .jumlah-input { width: 100%; background: rgba(99,102,241,0.08); border: 1px solid rgba(99,102,241,0.2); border-radius: 10px; padding: 0.5rem; color: #e2e8f0; font-weight: 700; font-size: 1.2rem; text-align: center; outline: none; transition: border-color 0.2s; }
    .jumlah-input:focus { border-color: #818cf8; }

    /* Prompt Input */
    .prompt-bar {
        display: flex; align-items: center;
        background: linear-gradient(145deg, #1e1e35, #1a1a2e);
        border: 1px solid rgba(99,102,241,0.15); border-radius: 16px;
        padding: 0 1.25rem; transition: border-color 0.3s; height: 56px;
    }
    .prompt-bar:focus-within { border-color: #818cf8; }
    .prompt-bar input {
        flex: 1; background: transparent; border: none; outline: none;
        color: #e2e8f0; font-size: 0.9rem; font-weight: 500;
        padding: 0.75rem 0;
    }
    .prompt-bar input::placeholder { color: #475569; }

    /* Generate Button */
    .btn-generate {
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        color: white; font-weight: 800; font-size: 0.95rem;
        padding: 0 2rem; border: none; border-radius: 16px;
        cursor: pointer; display: flex; align-items: center; gap: 0.6rem;
        transition: all 0.3s; box-shadow: 0 4px 20px rgba(99,102,241,0.3);
        height: 56px; white-space: nowrap;
    }
    .btn-generate:hover { transform: translateY(-2px); box-shadow: 0 6px 30px rgba(99,102,241,0.4); }
    .btn-generate:active { transform: scale(0.97); }
    .btn-generate:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
    .btn-generate svg { width: 20px; height: 20px; }

    /* Loading overlay */
    .loading-overlay {
        position: absolute; inset: 0; background: rgba(15,15,26,0.85);
        display: none; align-items: center; justify-content: center;
        flex-direction: column; gap: 1rem; border-radius: 24px; z-index: 10;
        backdrop-filter: blur(4px);
    }
    .loading-overlay.active { display: flex; }
    .loading-spinner {
        width: 48px; height: 48px; border: 3px solid rgba(99,102,241,0.2);
        border-top-color: #818cf8; border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }
    .loading-text { color: #a78bfa; font-weight: 600; font-size: 0.9rem; }
    .loading-dots::after { content: ''; animation: dots 1.5s steps(4,end) infinite; }
    @keyframes dots { 0%{content:''} 25%{content:'.'} 50%{content:'..'} 75%{content:'...'} }

    /* Toast notification */
    .toast { position: fixed; bottom: 2rem; right: 2rem; background: #1e1e35; border: 1px solid rgba(99,102,241,0.3); color: #a78bfa; padding: 0.75rem 1.25rem; border-radius: 12px; font-weight: 600; font-size: 0.85rem; z-index: 100; opacity: 0; transform: translateY(10px); transition: all 0.3s; }
    .toast.show { opacity: 1; transform: translateY(0); }

    /* Responsive */
    @media (max-width: 768px) {
        .form-grid { grid-template-columns: 1fr; }
        .upload-area { flex-wrap: wrap; }
    }
</style>

<div class="gen-page">
    {{-- HEADER --}}
    <div class="gen-header">
        <h1>⚡ Generate Soal AI</h1>
        <p>Upload materi, pilih jenis soal, dan biarkan AI membuat soal untukmu.</p>
    </div>

    {{-- FILE INFO BAR --}}
    @if(session('file_name'))
    <div class="file-info-bar">
        <div class="file-badge">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            {{ session('file_name') }}
        </div>
        <div class="file-badge" style="background:rgba(168,85,247,0.12);color:#c084fc;border-color:rgba(168,85,247,0.2)">
            {{ strtoupper(session('file_type')) }}
        </div>
    </div>
    @endif

    {{-- RESULT BOX --}}
    <div class="result-box" id="resultBox">
        <div class="loading-overlay" id="loadingOverlay">
            <div class="loading-spinner"></div>
            <div class="loading-text">AI sedang membuat soal<span class="loading-dots"></span></div>
        </div>

        @if(session('soal_json'))
            <div class="soal-container">
                @foreach(session('soal_json') as $soal)
                <div class="soal-item">
                    <div class="soal-header">Soal {{ $soal['nomor'] }} — {{ ucwords(str_replace('_', ' ', $soal['jenis'])) }}</div>
                    <p style="margin-bottom:0.75rem">{{ $soal['pertanyaan'] }}</p>
                    @if(!empty($soal['pilihan']) && is_array($soal['pilihan']))
                        @foreach($soal['pilihan'] as $huruf => $teks)
                        <div class="pilihan-item">
                            <span class="pilihan-label">{{ $huruf }}</span>
                            <span class="pilihan-text">{{ $teks }}</span>
                        </div>
                        @endforeach
                    @endif
                    <div class="jawaban-benar">✅ Jawaban: {{ $soal['jawaban'] }}</div>
                    @if(!empty($soal['penjelasan']))
                    <p style="color:#94a3b8;font-size:0.85rem;margin-top:0.5rem">💡 {{ $soal['penjelasan'] }}</p>
                    @endif
                </div>
                @endforeach
            </div>
        @elseif(session('error'))
            <div class="error-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('error') }}</span>
            </div>
        @elseif($errors->any())
            <div class="error-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ $errors->first() }}</span>
            </div>
        @else
            <div class="empty-state">
                <div class="empty-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                </div>
                <h3>Belum ada soal yang di-generate</h3>
                <p>Upload file materi (PDF, PPT, PPTX, atau gambar), lalu klik Generate untuk membuat soal otomatis.</p>
            </div>
        @endif
    </div>

    {{-- RESULT ACTIONS --}}
    @if(session('soal_json'))
    <div class="result-actions">
        <button class="action-btn action-btn-copy" onclick="copyResult()" id="copyBtn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
            <span>Salin</span>
        </button>
        <button class="action-btn action-btn-download" onclick="downloadResult()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            <span>Download</span>
        </button>
    </div>
    @endif

    {{-- FORM --}}
    <div class="form-section">
        <form action="{{ route('soal.generate') }}" method="POST" enctype="multipart/form-data" id="formGenerate">
            @csrf

            {{-- Row 1: Upload + Jenis Soal + Jumlah --}}
            <div style="display:flex; gap:0.75rem; margin-bottom:0.75rem; flex-wrap:wrap;">
                {{-- Upload File --}}
                <div class="upload-box" id="uploadBox" onclick="document.getElementById('input_file').click()">
                    <svg class="upload-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                    <span class="upload-label" id="fileLabel">Upload File</span>
                    <span class="upload-hint" id="fileHint">PDF, PPT, PPTX, JPG, PNG</span>
                    <input type="file" name="file_materi" id="input_file" style="display:none" accept=".pdf,.ppt,.pptx,.jpg,.jpeg,.png" required>
                </div>

                {{-- Jenis Soal --}}
                <div class="jenis-box">
                    <div class="jenis-title">Jenis Soal</div>
                    <label class="jenis-option">
                        <input type="checkbox" name="jenis_soal[]" value="pilihan_ganda" checked> Pilihan Ganda
                    </label>
                    <label class="jenis-option">
                        <input type="checkbox" name="jenis_soal[]" value="benar_salah"> Benar / Salah
                    </label>
                    <label class="jenis-option">
                        <input type="checkbox" name="jenis_soal[]" value="essay"> Isian Singkat
                    </label>
                </div>

                {{-- Jumlah Soal --}}
                <div class="jumlah-box">
                    <label>Jumlah</label>
                    <input type="number" name="jumlah_soal" value="5" min="1" max="20" class="jumlah-input">
                </div>
            </div>

            {{-- Row 2: Prompt + Generate Button --}}
            <div style="display:flex; gap:0.75rem;">
                <div class="prompt-bar" style="flex:1;">
                    <svg style="width:20px;height:20px;color:#475569;margin-right:0.5rem;flex-shrink:0" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                    <input type="text" name="perintah_tambahan" placeholder="Instruksi tambahan... (opsional, contoh: Fokus pada bab 3 tentang database)">
                </div>
                <button type="submit" class="btn-generate" id="btnSubmit">
                    <span id="btnText">Generate</span>
                    <svg id="iconFlash" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Toast --}}
<div class="toast" id="toast"></div>

</main>
</x-layout.app_user>

{{-- SCRIPTS --}}
<script>
    const fileInput = document.getElementById('input_file');
    const uploadBox = document.getElementById('uploadBox');
    const fileLabel = document.getElementById('fileLabel');
    const fileHint = document.getElementById('fileHint');
    const form = document.getElementById('formGenerate');
    const btnText = document.getElementById('btnText');
    const btnSubmit = document.getElementById('btnSubmit');
    const loadingOverlay = document.getElementById('loadingOverlay');
    const toast = document.getElementById('toast');

    // File upload handler
    fileInput.addEventListener('change', () => {
        if (fileInput.files.length > 0) {
            const file = fileInput.files[0];
            const sizeMB = (file.size / 1024 / 1024).toFixed(1);
            uploadBox.classList.add('file-ready');
            fileLabel.textContent = file.name.length > 18 ? file.name.substring(0, 15) + '...' : file.name;
            fileHint.textContent = `${sizeMB} MB`;
        }
    });

    // Form submit handler
    form.addEventListener('submit', (e) => {
        // Validate at least one jenis soal
        const checked = form.querySelectorAll('input[name="jenis_soal[]"]:checked');
        if (checked.length === 0) {
            e.preventDefault();
            showToast('Pilih minimal 1 jenis soal!');
            return;
        }

        btnText.textContent = 'Generating...';
        btnSubmit.disabled = true;
        if (loadingOverlay) loadingOverlay.classList.add('active');
    });

    // Build text from soal_json
    function buildSoalText() {
        const soalData = @json(session('soal_json', []));
        if (!soalData || soalData.length === 0) return '';
        let text = '';
        soalData.forEach(s => {
            text += `Soal ${s.nomor} (${s.jenis})\n`;
            text += `${s.pertanyaan}\n`;
            if (s.pilihan) {
                Object.entries(s.pilihan).forEach(([k, v]) => { text += `  ${k}. ${v}\n`; });
            }
            text += `Jawaban: ${s.jawaban}\n`;
            if (s.penjelasan) text += `Penjelasan: ${s.penjelasan}\n`;
            text += `\n`;
        });
        return text;
    }

    // Copy result
    function copyResult() {
        const text = buildSoalText();
        if (text) {
            navigator.clipboard.writeText(text).then(() => {
                const btn = document.getElementById('copyBtn');
                btn.querySelector('span').textContent = 'Tersalin!';
                setTimeout(() => { btn.querySelector('span').textContent = 'Salin'; }, 2000);
                showToast('Soal berhasil disalin!');
            });
        }
    }

    // Download result as text file
    function downloadResult() {
        const text = buildSoalText();
        if (text) {
            const blob = new Blob([text], { type: 'text/plain' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'soal-generate-{{ now()->format("Y-m-d-His") }}.txt';
            a.click();
            URL.revokeObjectURL(url);
            showToast('File berhasil didownload!');
        }
    }

    // Toast notification
    function showToast(msg) {
        toast.textContent = msg;
        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 3000);
    }

    // Drag & Drop
    uploadBox.addEventListener('dragover', (e) => { e.preventDefault(); uploadBox.classList.add('active'); });
    uploadBox.addEventListener('dragleave', () => uploadBox.classList.remove('active'));
    uploadBox.addEventListener('drop', (e) => {
        e.preventDefault();
        uploadBox.classList.remove('active');
        if (e.dataTransfer.files.length > 0) {
            fileInput.files = e.dataTransfer.files;
            fileInput.dispatchEvent(new Event('change'));
        }
    });
</script>