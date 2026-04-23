<?php

namespace App\Http\Controllers;

use App\Models\QrCode as QrCodeModel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QrController extends Controller
{
    /**
     * Public scan endpoint: log the scan, increment counter, redirect to restaurant menu.
     */
    public function scan(Request $request, QrCodeModel $qr): Response
    {
        abort_unless($qr->is_active && $qr->restaurant->is_active, 404);

        DB::transaction(function () use ($qr, $request) {
            $qr->increment('scan_count');
            $qr->scans()->create([
                'restaurant_id' => $qr->restaurant_id,
                'ip'            => $request->ip(),
                'user_agent'    => substr((string) $request->userAgent(), 0, 512),
                'scanned_at'    => now(),
            ]);
        });

        return redirect()->route('menu.show', $qr->restaurant->slug);
    }

    /**
     * Download the QR code as SVG (authenticated, owner-only).
     */
    public function downloadSvg(QrCodeModel $qr): Response
    {
        $this->authorizeOwner($qr);

        $svg = $this->makeQr($qr)->format('svg')->size(500)->margin(2)->generate(route('qr.scan', $qr));

        $filename = $this->filename($qr, 'svg');

        return response((string) $svg, 200, [
            'Content-Type'        => 'image/svg+xml',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Download the QR code as a print-ready PDF table-tent card.
     */
    public function downloadPdf(QrCodeModel $qr): Response
    {
        $this->authorizeOwner($qr);

        $restaurant = $qr->restaurant;
        $qrSvg = (string) $this->makeQr($qr)->format('svg')->size(400)->margin(1)->generate(route('qr.scan', $qr));
        // dompdf renders base64-embedded SVGs most reliably
        $qrDataUri = 'data:image/svg+xml;base64,' . base64_encode($qrSvg);

        $pdf = Pdf::loadView('pdf.qr-card', [
            'restaurant' => $restaurant,
            'qr'         => $qr,
            'qrDataUri'  => $qrDataUri,
        ])->setPaper('a5', 'portrait');

        $filename = $this->filename($qr, 'pdf');

        return $pdf->download($filename);
    }

    /**
     * Inline SVG preview (used by the dashboard for thumbnail rendering).
     */
    public function previewSvg(QrCodeModel $qr): Response
    {
        $this->authorizeOwner($qr);

        $svg = $this->makeQr($qr)->format('svg')->size(240)->margin(1)->generate(route('qr.scan', $qr));

        return response((string) $svg, 200, [
            'Content-Type'  => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    protected function makeQr(QrCodeModel $qr)
    {
        return QrCode::encoding('UTF-8')->errorCorrection('M');
    }

    protected function authorizeOwner(QrCodeModel $qr): void
    {
        abort_unless(
            auth()->check() && $qr->restaurant->user_id === auth()->id(),
            403
        );
    }

    protected function filename(QrCodeModel $qr, string $ext): string
    {
        $base = \Illuminate\Support\Str::slug($qr->restaurant->name . '-' . $qr->label);
        return "{$base}.{$ext}";
    }
}
