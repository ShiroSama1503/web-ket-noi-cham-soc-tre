<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\VaiTroAdmin;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $actor = auth()->user();

        if (
            ! $actor instanceof User
            || ($data['role'] === VaiTroAdmin::SUPER_ADMIN->value && ! $actor->laVaiTro(VaiTroAdmin::SUPER_ADMIN))
        ) {
            throw new AccessDeniedHttpException;
        }

        return $data;
    }
}
