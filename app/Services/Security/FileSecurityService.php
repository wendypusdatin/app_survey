<?php

namespace App\Services\Security;

use Illuminate\Http\UploadedFile;
use RuntimeException;

class FileSecurityService
{
    protected array $allowedMimes = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp',
        'text/csv',
        'text/plain',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    protected array $forbiddenExtensions = [
        'php', 'phtml', 'php3', 'php4', 'php5', 'phar',
        'exe', 'sh', 'bat', 'cmd', 'js', 'html', 'htm', 'svg'
    ];

    public function validateSafeFile(UploadedFile $file): bool
    {
        $originalName = strtolower($file->getClientOriginalName());

        foreach ($this->forbiddenExtensions as $ext) {
            if (str_contains($originalName, '.' . $ext)) {
                throw new RuntimeException('Format nama file terdeteksi berisiko dan ditolak sistem.');
            }
        }

        $mime = $file->getMimeType();
        if (!in_array($mime, $this->allowedMimes, true)) {
            throw new RuntimeException('Tipe file (' . $mime . ') tidak diizinkan oleh kebijakan keamanan.');
        }

        return true;
    }
}
