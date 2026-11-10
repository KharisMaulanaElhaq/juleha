<?php

namespace App\Filament\Resources\LegalDocuments\Pages;

use App\Filament\Resources\LegalDocuments\LegalDocumentResource;
use App\Models\LegalDocument;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditLegalDocument extends EditRecord
{
    protected static string $resource = LegalDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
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

        if (($data['status'] ?? null) === LegalDocument::STATUS_PUBLISHED && empty($this->record->published_at)) {
            $data['published_by'] = auth()->id();
            $data['published_at'] = now();
        }

        return $data;
    }
}
