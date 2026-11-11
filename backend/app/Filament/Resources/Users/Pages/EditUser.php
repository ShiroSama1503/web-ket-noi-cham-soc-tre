<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\VaiTroAdmin;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\EditRecord;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $actor = auth()->user();
        $record = $this->getRecord();

        if (! $actor instanceof User || ! $record instanceof User) {
            throw new AccessDeniedHttpException;
        }

        if (
            ! $actor->laVaiTro(VaiTroAdmin::SUPER_ADMIN)
            && (
                $record->laVaiTro(VaiTroAdmin::SUPER_ADMIN)
                || ($data['role'] ?? $record->role->value) === VaiTroAdmin::SUPER_ADMIN->value
            )
        ) {
            throw new AccessDeniedHttpException;
        }

        if ($actor->is($record)) {
            $role = $data['role'] ?? $record->role->value;
            $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $record->is_active;

            if ($role !== $record->role->value || $isActive !== $record->is_active) {
                throw new AccessDeniedHttpException;
            }
        }

        return $data;
    }
}
