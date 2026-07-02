<?php

namespace App\Http\Controllers;

use App\Models\InvoiceRun;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DownloadController extends Controller
{
    public function invoicePdf(InvoiceRun $invoiceRun): Response
    {
        abort_if(blank($invoiceRun->pdf_storage_path), 404);
        abort_unless(Storage::exists($invoiceRun->pdf_storage_path), 404);

        return response(Storage::get($invoiceRun->pdf_storage_path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="invoice-'.$invoiceRun->id.'.pdf"',
        ]);
    }

    public function backup(string $backup): BinaryFileResponse
    {
        abort_unless(preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}\/invoice-automation-backup-[0-9-]+\.tar\.gz$/', $backup) === 1, 404);

        $path = storage_path('app/backups/'.$backup);

        abort_unless(File::exists($path), 404);

        return response()->download($path);
    }
}
