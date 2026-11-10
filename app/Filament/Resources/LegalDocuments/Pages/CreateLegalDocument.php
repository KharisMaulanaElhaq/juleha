<?php

namespace App\Filament\Resources\LegalDocuments\Pages;

use App\Filament\Resources\LegalDocuments\LegalDocumentResource;
use App\Models\LegalDocument;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateLegalDocument extends CreateRecord
{
    protected static string $resource = LegalDocumentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (($data['status'] ?? null) === LegalDocument::STATUS_PUBLISHED) {
            $content = (string) ($data['content'] ?? '');
            if (preg_match('/\[ISI[^\]]*\]/i', $content)) {
                Notification::make()
                    ->title('Gagal Menerbitkan Dokumen')
                    ->body('Dokumen tidak dapat diterbitkan karena masih memuat placeholder [ISI] yang belum diisi oleh pengurus.')
                    ->danger()
                    ->send();

                $this->halt();
            }
        }

        if (($data['status'] ?? null) === LegalDocument::STATUS_PUBLISHED) {
            $data['published_by'] = auth()->id();
            $data['published_at'] = now();
        }

        return $data;
    }
}
