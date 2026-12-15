<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class MagazineController extends Controller
{
    /**
     * Show the magazine PDF from config/magazine.php, or a "coming soon"
     * message when the file has not been uploaded yet.
     */
    public function __invoke(): Response
    {
        $disk = Storage::disk(config()->string('magazine.disk'));
        $pdfPath = config()->string('magazine.pdf_path');

        return Inertia::render('Magazine', [
            'pdfUrl' => $disk->exists($pdfPath) ? $disk->url($pdfPath) : null,
        ]);
    }
}
