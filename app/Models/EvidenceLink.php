<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $document_id
 * @property bool $perlu_ditinjau dibawa dari periode lalu dan belum dipastikan masih berlaku
 * @property-read Document $dokumen
 */
#[Fillable(['document_id', 'perlu_ditinjau'])]
class EvidenceLink extends Model
{
    public $timestamps = false;

    /** @return BelongsTo<Document, $this> */
    public function dokumen(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['perlu_ditinjau' => 'boolean'];
    }
}
