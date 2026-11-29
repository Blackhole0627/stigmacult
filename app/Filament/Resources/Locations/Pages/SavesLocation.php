<?php

namespace App\Filament\Resources\Locations\Pages;

use App\Models\Location;
use App\Support\Text;
use Illuminate\Validation\ValidationException;

/**
 * Shared by the create and edit pages: maps the "Mercado" choice to is_open
 * and blocks a duplicate name inside the same region (accents and case ignored).
 */
trait SavesLocation
{
    protected function prepareLocationData(array $data, ?Location $record = null): array
    {
        $data['is_open'] = match ($this->data['open_mode'] ?? 'inherit') {
            'open' => true, 'closed' => false, default => null,
        };

        if (($data['type'] ?? null) === 'country') {
            $data['parent_id'] = null;
        }

        $normalized = Text::normalize($data['name']['pt_BR'] ?? $data['name']['pt_PT'] ?? '');
        $duplicate = Location::query()
            ->where('parent_id', $data['parent_id'] ?? null)
            ->where(fn ($q) => $q->where('name_normalized', $normalized)->orWhere('slug', $data['slug']))
            ->when($record, fn ($q) => $q->whereKeyNot($record->id))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'data.name.pt_BR' => 'Já existe um local com este nome ou slug dentro da mesma região.',
            ]);
        }

        return $data;
    }
}
