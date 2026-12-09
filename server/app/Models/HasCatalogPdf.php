<?php

namespace App\Models;

use Illuminate\Support\Facades\Storage;

trait HasCatalogPdf
{
    protected static function bootHasCatalogPdf(): void
    {
        static::updated(function (Trip|Hotel $record): void {
            if ($record->wasChanged(static::PDF_COLUMN)) {
                $record->removePdfAfterCommit($record->getRawOriginal(static::PDF_COLUMN));
            }
        });

        static::forceDeleted(function (Trip|Hotel $record): void {
            $record->removePdfAfterCommit($record->getAttribute(static::PDF_COLUMN));
        });
    }

    public function pdfFile(): ?string
    {
        $path = $this->getAttribute(static::PDF_COLUMN);
        $disk = Storage::disk(static::PDF_DISK);

        return $path && $disk->fileExists($path) ? $disk->path($path) : null;
    }

    private function removePdfAfterCommit(?string $path): void
    {
        if ($path === null) {
            return;
        }

        $this->getConnection()->afterCommit(static function () use ($path): void {
            if (! static::withTrashed()->where(static::PDF_COLUMN, $path)->exists()) {
                Storage::disk(static::PDF_DISK)->delete($path);
            }
        });
    }
}
