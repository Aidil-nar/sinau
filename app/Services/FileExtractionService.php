<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpPresentation\IOFactory as PresentationIOFactory;
use PhpOffice\PhpPresentation\Shape\RichText;
use PhpOffice\PhpPresentation\Shape\RichText\Run;
use PhpOffice\PhpPresentation\Shape\RichText\BreakElement;
use PhpOffice\PhpPresentation\Shape\Table;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;

class FileExtractionService
{
    /** Batas ukuran image sebelum dikompres */
    const IMAGE_SIZE_THRESHOLD = 512 * 1024; // 512 KB

    /** Max lebar/tinggi image */
    const IMAGE_MAX_DIMENSION = 1920;

    /** Kualitas JPEG setelah kompresi */
    const IMAGE_QUALITY = 75;

    /** Format file yang didukung */
    const ALLOWED_EXTENSIONS = ['pdf', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];

    /** Max ukuran file */
    const MAX_FILE_SIZE = 50 * 1024 * 1024; // 50 MB

    /**
     * Validasi file sebelum diproses.
     * @throws \InvalidArgumentException
     */
    public function validate(UploadedFile $file): void
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (!in_array($extension, self::ALLOWED_EXTENSIONS)) {
            throw new \InvalidArgumentException(
                "Format .{$extension} tidak didukung. Format yang diterima: " .
                implode(', ', self::ALLOWED_EXTENSIONS)
            );
        }

        if ($file->getSize() > self::MAX_FILE_SIZE) {
            $sizeMb = round($file->getSize() / 1024 / 1024, 1);
            throw new \InvalidArgumentException(
                "Ukuran file ({$sizeMb} MB) melebihi batas maksimal 50 MB."
            );
        }
    }

    /**
     * Ekstrak konten dari file berdasarkan tipenya.
     *
     * @return string  Teks hasil ekstraksi, atau string khusus untuk image
     * @throws \Exception
     */
    public function extract(UploadedFile $file): string
    {
        $this->validate($file);

        $extension = strtolower($file->getClientOriginalExtension());

        Log::info('FileExtraction: Start', [
            'name'      => $file->getClientOriginalName(),
            'extension' => $extension,
            'size_kb'   => round($file->getSize() / 1024, 1),
            'mime'      => $file->getMimeType(),
        ]);

        $result = match ($extension) {
            'pdf'              => $this->extractPdf($file),
            'pptx'             => $this->extractPptx($file),
            'ppt'              => $this->extractPptLegacy($file),
            'jpg', 'jpeg', 'png' => $this->extractImage($file),
            default => throw new \Exception("Tipe file .{$extension} tidak didukung."),
        };

        Log::info('FileExtraction: Done', [
            'name'        => $file->getClientOriginalName(),
            'is_image'    => str_starts_with($result, '[IMAGE_BASE64:'),
            'text_length' => str_starts_with($result, '[IMAGE_BASE64:') ? 0 : strlen($result),
        ]);

        return $result;
    }

    // ─── PDF ─────────────────────────────────────────────────────────────────

    /**
     * Ekstrak teks dari PDF menggunakan smalot/pdfparser.
     */
    protected function extractPdf(UploadedFile $file): string
    {
        $parser  = new \Smalot\PdfParser\Parser();
        $pdf     = $parser->parseFile($file->path());
        $rawText = $pdf->getText();

        if (empty(trim($rawText))) {
            throw new \RuntimeException(
                'PDF tidak mengandung teks yang dapat dibaca. ' .
                'Kemungkinan berupa scan gambar — coba upload sebagai JPG/PNG.'
            );
        }

        return $this->sanitize($rawText);
    }

    // ─── PPTX ────────────────────────────────────────────────────────────────

    /**
     * Ekstrak teks dari PPTX menggunakan phpoffice/phppresentation.
     * Slide per slide, termasuk tabel.
     */
    protected function extractPptx(UploadedFile $file): string
    {
        try {
            $presentation = PresentationIOFactory::load($file->path());
            $text         = '';
            $slideNum     = 1;

            foreach ($presentation->getAllSlides() as $slide) {
                $text .= "=== Slide {$slideNum} ===\n";

                foreach ($slide->getShapeCollection() as $shape) {
                    if ($shape instanceof RichText) {
                        $text .= $this->extractRichText($shape);
                    } elseif ($shape instanceof Table) {
                        $text .= $this->extractTable($shape);
                    }
                }

                $text .= "\n";
                $slideNum++;
            }

            if (empty(trim($text))) {
                throw new \RuntimeException('PPTX tidak mengandung teks yang dapat dibaca.');
            }

            return $this->sanitize($text);

        } catch (\Exception $e) {
            Log::warning('PhpPresentation failed, fallback to ZIP parser', [
                'error' => $e->getMessage(),
                'file'  => $file->getClientOriginalName(),
            ]);
            return $this->extractPptxZip($file);
        }
    }

    /**
     * Ekstrak RichText dari shape PPTX.
     */
    protected function extractRichText(RichText $shape): string
    {
        $text = '';
        foreach ($shape->getParagraphs() as $paragraph) {
            $line = '';
            foreach ($paragraph->getRichTextElements() as $element) {
                if ($element instanceof Run) {
                    $line .= $element->getText();
                } elseif ($element instanceof BreakElement) {
                    $line .= "\n";
                }
            }
            if (!empty(trim($line))) {
                $text .= trim($line) . "\n";
            }
        }
        return $text;
    }

    /**
     * Ekstrak teks dari tabel PPTX.
     */
    protected function extractTable(Table $shape): string
    {
        $text = '';
        foreach ($shape->getRows() as $row) {
            $cells = [];
            foreach ($row->getCells() as $cell) {
                $cellText = '';
                foreach ($cell->getParagraphs() as $paragraph) {
                    foreach ($paragraph->getRichTextElements() as $element) {
                        if ($element instanceof Run) {
                            $cellText .= $element->getText();
                        }
                    }
                }
                if (!empty(trim($cellText))) {
                    $cells[] = trim($cellText);
                }
            }
            if (!empty($cells)) {
                $text .= implode(' | ', $cells) . "\n";
            }
        }
        return $text;
    }

    /**
     * Fallback: ekstrak PPTX via ZIP + XML parsing.
     */
    protected function extractPptxZip(UploadedFile $file): string
    {
        $text = '';
        $zip  = new \ZipArchive();

        if ($zip->open($file->path()) !== true) {
            throw new \RuntimeException('Gagal membuka file PPTX.');
        }

        $slideIndex = 1;
        while (($slideXml = $zip->getFromName("ppt/slides/slide{$slideIndex}.xml")) !== false) {
            $xml = simplexml_load_string($slideXml);
            if ($xml !== false) {
                $ns = $xml->getNamespaces(true);
                $xml->registerXPathNamespace('a', $ns['a'] ?? 'http://schemas.openxmlformats.org/drawingml/2006/main');
                foreach ($xml->xpath('//a:t') as $node) {
                    $text .= (string) $node . ' ';
                }
                $text .= "\n";
            }
            $slideIndex++;
        }
        $zip->close();

        return $this->sanitize($text);
    }

    /**
     * Fallback untuk file .ppt binary (format lama Office 97-2003).
     */
    protected function extractPptLegacy(UploadedFile $file): string
    {
        $content = file_get_contents($file->path());
        $text    = '';

        foreach (explode("\n", $content) as $line) {
            $clean = preg_replace('/[^\x20-\x7E\n\r\t]/', '', $line);
            if (strlen(trim($clean)) > 3) {
                $text .= trim($clean) . "\n";
            }
        }

        return $this->sanitize($text);
    }

    // ─── IMAGE ───────────────────────────────────────────────────────────────

    /**
     * Proses image:
     * - Kompres dengan Intervention Image jika > threshold
     * - Return base64 untuk dikirim ke Groq Vision API
     *
     * Format return: [IMAGE_BASE64:{mimeType}:{base64}]
     */
    protected function extractImage(UploadedFile $file): string
    {
        $filePath = $file->path();
        $fileSize = filesize($filePath);
        $mimeType = $file->getMimeType();

        if ($fileSize > self::IMAGE_SIZE_THRESHOLD) {
            try {
                $manager = new ImageManager(new GdDriver());
                $image   = $manager->read($filePath);
                $image->scaleDown(self::IMAGE_MAX_DIMENSION, self::IMAGE_MAX_DIMENSION);
                $encoded  = $image->toJpeg(self::IMAGE_QUALITY);
                $base64   = base64_encode((string) $encoded);
                $mimeType = 'image/jpeg';

                Log::info('FileExtraction: Image compressed', [
                    'original_kb'   => round($fileSize / 1024, 1),
                    'compressed_kb' => round(strlen((string) $encoded) / 1024, 1),
                ]);
            } catch (\Exception $e) {
                Log::warning('Image compression failed, using original', ['error' => $e->getMessage()]);
                $base64 = base64_encode(file_get_contents($filePath));
            }
        } else {
            $base64 = base64_encode(file_get_contents($filePath));
        }

        return "[IMAGE_BASE64:{$mimeType}:{$base64}]";
    }

    // ─── UTILITY ─────────────────────────────────────────────────────────────

    /**
     * Sanitasi teks hasil ekstraksi.
     */
    protected function sanitize(string $text): string
    {
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');

        $text = str_replace(
            ["\u{2018}", "\u{2019}", "\u{201C}", "\u{201D}", "\u{2013}", "\u{2014}", "\u{2026}"],
            ["'",        "'",        '"',        '"',        '-',        '-',        '...'],
            $text
        );

        // Hapus karakter non-printable
        $text = preg_replace('/[^\x20-\x7E\n\r\t]/u', '', $text);

        // Normalisasi baris kosong
        $text = preg_replace('/\n{3,}/', "\n\n", $text);

        return trim($text);
    }
}
