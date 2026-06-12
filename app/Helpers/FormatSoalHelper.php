<?php

namespace App\Helpers;

use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use PhpOffice\PhpPresentation\IOFactory as PresentationIOFactory;

class FormatSoalHelper
{
    /** Batas ukuran image sebelum dikompres (bytes) */
    const IMAGE_SIZE_THRESHOLD = 512 * 1024; // 512 KB

    /** Max lebar/tinggi image sebelum dikompres */
    const IMAGE_MAX_DIMENSION = 1920;

    /** Kualitas JPEG setelah kompresi */
    const IMAGE_QUALITY = 75;

    /**
     * Format output AI menjadi HTML yang rapi dan konsisten.
     */
    public static function formatToHtml(string $rawText): string
    {
        // Bersihkan karakter aneh
        $text = self::cleanText($rawText);

        // Format nomor soal menjadi heading
        $text = preg_replace('/^(Soal\s*\d+)/mi', '<div class="soal-item"><div class="soal-header">$1</div>', $text);

        // Format jawaban benar
        $text = preg_replace('/^(✅\s*Jawaban:\s*.+)$/mi', '<div class="jawaban-benar">$1</div></div>', $text);

        // Format pilihan A-D
        $text = preg_replace('/^([A-D])\.\s*(.+)$/mi', '<div class="pilihan-item"><span class="pilihan-label">$1</span><span class="pilihan-text">$2</span></div>', $text);

        // Bersihkan baris kosong berlebihan
        $text = preg_replace('/\n{3,}/', "\n\n", $text);

        // Wrap dalam container
        $text = '<div class="soal-container">' . nl2br(trim($text)) . '</div>';

        return $text;
    }

    /**
     * Bersihkan teks dari karakter yang tidak diinginkan.
     */
    public static function cleanText(string $text): string
    {
        // Hapus markdown formatting
        $text = preg_replace('/\*\*(.+?)\*\*/', '$1', $text);
        $text = preg_replace('/##\s*/', '', $text);
        $text = preg_replace('/\*(.+?)\*/', '$1', $text);

        // Hapus karakter non-printable
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);

        return trim($text);
    }

    /**
     * Validasi file sebelum diproses.
     * Throw exception jika tidak valid.
     */
    public static function validateFile($file): void
    {
        $allowedExtensions = ['pdf', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];
        $maxSizeBytes = 50 * 1024 * 1024; // 50 MB

        $extension = strtolower($file->getClientOriginalExtension());

        if (!in_array($extension, $allowedExtensions)) {
            throw new \InvalidArgumentException(
                "Format file .{$extension} tidak didukung. Format yang didukung: " . implode(', ', $allowedExtensions)
            );
        }

        if ($file->getSize() > $maxSizeBytes) {
            $sizeMb = round($file->getSize() / 1024 / 1024, 1);
            throw new \InvalidArgumentException(
                "Ukuran file ({$sizeMb} MB) melebihi batas maksimal 50 MB."
            );
        }

        // Validasi MIME type
        $allowedMimes = [
            'application/pdf',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'image/jpeg',
            'image/png',
        ];

        $mime = $file->getMimeType();
        if (!in_array($mime, $allowedMimes)) {
            // Beberapa browser kirim mime yang berbeda, double check dari extension
            $mimeByExt = [
                'pdf'  => 'application/pdf',
                'ppt'  => 'application/vnd.ms-powerpoint',
                'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png'  => 'image/png',
            ];
            if (!isset($mimeByExt[$extension])) {
                throw new \InvalidArgumentException("Tipe file tidak valid: {$mime}");
            }
        }
    }

    /**
     * Extract teks dari file yang diupload berdasarkan tipe.
     */
    public static function extractTextFromFile($file): string
    {
        // Validasi terlebih dahulu
        self::validateFile($file);

        $extension = strtolower($file->getClientOriginalExtension());

        return match ($extension) {
            'pdf'         => self::extractFromPdf($file),
            'ppt', 'pptx' => self::extractFromPpt($file),
            'jpg', 'jpeg', 'png' => self::extractFromImage($file),
            default => throw new \Exception("Format file .{$extension} tidak didukung."),
        };
    }

    /**
     * Extract teks dari PDF menggunakan smalot/pdfparser.
     */
    protected static function extractFromPdf($file): string
    {
        $parser = new \Smalot\PdfParser\Parser();
        $pdf    = $parser->parseFile($file->path());
        $rawText = $pdf->getText();

        if (empty(trim($rawText))) {
            throw new \RuntimeException(
                'PDF tidak mengandung teks yang dapat dibaca. ' .
                'Kemungkinan PDF berisi scan gambar — coba upload sebagai JPG/PNG.'
            );
        }

        return self::sanitizeExtractedText($rawText);
    }

    /**
     * Extract teks dari PPT/PPTX.
     * - PPTX: gunakan phpoffice/phppresentation (lebih andal)
     * - PPT : fallback ke ZIP+XML / binary parsing
     */
    protected static function extractFromPpt($file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'pptx') {
            return self::extractFromPptxPhpPresentation($file);
        }

        // Untuk .ppt (format lama binary)
        return self::extractFromPptBinary($file);
    }

    /**
     * Extract teks dari PPTX menggunakan phpoffice/phppresentation.
     * Membaca teks slide per slide dengan tepat.
     */
    protected static function extractFromPptxPhpPresentation($file): string
    {
        try {
            $presentation = PresentationIOFactory::load($file->path());
            $text         = '';
            $slideNumber  = 1;

            foreach ($presentation->getAllSlides() as $slide) {
                $text .= "=== Slide {$slideNumber} ===\n";

                foreach ($slide->getShapeCollection() as $shape) {
                    // Rich text shapes (text box, title, content)
                    if ($shape instanceof \PhpOffice\PhpPresentation\Shape\RichText) {
                        foreach ($shape->getParagraphs() as $paragraph) {
                            $paragraphText = '';
                            foreach ($paragraph->getRichTextElements() as $element) {
                                if ($element instanceof \PhpOffice\PhpPresentation\Shape\RichText\Run) {
                                    $paragraphText .= $element->getText();
                                } elseif ($element instanceof \PhpOffice\PhpPresentation\Shape\RichText\BreakElement) {
                                    $paragraphText .= "\n";
                                }
                            }
                            if (!empty(trim($paragraphText))) {
                                $text .= trim($paragraphText) . "\n";
                            }
                        }
                    }

                    // Table shapes
                    if ($shape instanceof \PhpOffice\PhpPresentation\Shape\Table) {
                        foreach ($shape->getRows() as $row) {
                            $rowTexts = [];
                            foreach ($row->getCells() as $cell) {
                                $cellText = '';
                                foreach ($cell->getParagraphs() as $paragraph) {
                                    foreach ($paragraph->getRichTextElements() as $element) {
                                        if ($element instanceof \PhpOffice\PhpPresentation\Shape\RichText\Run) {
                                            $cellText .= $element->getText();
                                        }
                                    }
                                }
                                if (!empty(trim($cellText))) {
                                    $rowTexts[] = trim($cellText);
                                }
                            }
                            if (!empty($rowTexts)) {
                                $text .= implode(' | ', $rowTexts) . "\n";
                            }
                        }
                    }
                }

                $text .= "\n";
                $slideNumber++;
            }

            if (empty(trim($text))) {
                throw new \RuntimeException('PPTX tidak mengandung teks yang dapat dibaca.');
            }

            return self::sanitizeExtractedText($text);
        } catch (\Exception $e) {
            // Fallback ke ZIP parsing jika PhpPresentation gagal
            \Illuminate\Support\Facades\Log::warning('PhpPresentation failed, falling back to ZIP parser: ' . $e->getMessage());
            return self::extractFromPptxZip($file);
        }
    }

    /**
     * Fallback: Extract teks dari PPTX dengan ZIP + XML parsing.
     */
    protected static function extractFromPptxZip($file): string
    {
        $text = '';
        $zip  = new \ZipArchive();

        if ($zip->open($file->path()) === true) {
            $slideIndex = 1;
            while (($slideXml = $zip->getFromName("ppt/slides/slide{$slideIndex}.xml")) !== false) {
                $xml = simplexml_load_string($slideXml);
                if ($xml !== false) {
                    $namespaces = $xml->getNamespaces(true);
                    $xml->registerXPathNamespace('a', $namespaces['a'] ?? 'http://schemas.openxmlformats.org/drawingml/2006/main');
                    $textNodes = $xml->xpath('//a:t');
                    foreach ($textNodes as $node) {
                        $text .= (string) $node . ' ';
                    }
                    $text .= "\n";
                }
                $slideIndex++;
            }
            $zip->close();
        }

        return self::sanitizeExtractedText($text);
    }

    /**
     * Fallback: Extract teks dari PPT binary (format lama).
     */
    protected static function extractFromPptBinary($file): string
    {
        $content = file_get_contents($file->path());
        $text    = '';
        $lines   = explode("\n", $content);

        foreach ($lines as $line) {
            $clean = preg_replace('/[^\x20-\x7E\n\r\t]/', '', $line);
            if (strlen(trim($clean)) > 3) {
                $text .= trim($clean) . "\n";
            }
        }

        return self::sanitizeExtractedText($text);
    }

    /**
     * Proses image:
     * 1. Kompres jika ukuran > threshold menggunakan Intervention Image
     * 2. Encode ke base64 untuk dikirim ke Groq Vision API
     *
     * Return format: [IMAGE_BASE64:{mimeType}:{base64data}]
     */
    protected static function extractFromImage($file): string
    {
        $mimeType = $file->getMimeType();
        $filePath = $file->path();
        $fileSize = filesize($filePath);

        // Jika ukuran besar, kompres dahulu
        if ($fileSize > self::IMAGE_SIZE_THRESHOLD) {
            try {
                $manager = new ImageManager(new GdDriver());
                $image   = $manager->read($filePath);

                // Resize jika dimensi terlalu besar
                $image->scaleDown(self::IMAGE_MAX_DIMENSION, self::IMAGE_MAX_DIMENSION);

                // Encode ke JPEG dengan kualitas tertentu
                $encoded  = $image->toJpeg(self::IMAGE_QUALITY);
                $base64   = base64_encode((string) $encoded);
                $mimeType = 'image/jpeg';

                \Illuminate\Support\Facades\Log::info('Image compressed', [
                    'original_size' => $fileSize,
                    'file' => $file->getClientOriginalName(),
                ]);
            } catch (\Exception $e) {
                // Fallback ke file asli jika kompresi gagal
                \Illuminate\Support\Facades\Log::warning('Image compression failed, using original: ' . $e->getMessage());
                $base64 = base64_encode(file_get_contents($filePath));
            }
        } else {
            // File kecil, langsung encode
            $base64 = base64_encode(file_get_contents($filePath));
        }

        return "[IMAGE_BASE64:{$mimeType}:{$base64}]";
    }

    /**
     * Sanitize teks yang sudah diekstrak.
     */
    protected static function sanitizeExtractedText(string $text): string
    {
        // Convert encoding
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');

        // Replace karakter tipografi
        $text = str_replace(
            ["\u{2018}", "\u{2019}", "\u{201C}", "\u{201D}", "\u{2013}", "\u{2014}", "\u{2026}"],
            ["'",        "'",        '"',        '"',        '-',        '-',        '...'],
            $text
        );

        // Hapus karakter non-printable kecuali newline/tab
        $text = preg_replace('/[^\x20-\x7E\n\r\t]/u', '', $text);

        // Hapus baris kosong berlebihan
        $text = preg_replace('/\n{3,}/', "\n\n", $text);

        return trim($text);
    }

    /**
     * Helper: dapatkan info file untuk logging/debug.
     */
    public static function getFileInfo($file): array
    {
        return [
            'name'      => $file->getClientOriginalName(),
            'extension' => strtolower($file->getClientOriginalExtension()),
            'mime'      => $file->getMimeType(),
            'size_kb'   => round($file->getSize() / 1024, 1),
        ];
    }
}
