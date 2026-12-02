<?php

namespace App\Enums;

enum Role: string
{
    case FalconAdmin = 'falcon_admin';
    case FalconStaff = 'falcon_staff';
    case ClientOwner = 'client_owner';
    case ClientUploader = 'client_uploader';
    case ClientViewer = 'client_viewer';

    public function isFalcon(): bool
    {
        return in_array($this, [self::FalconAdmin, self::FalconStaff], true);
    }

    public function isClient(): bool
    {
        return ! $this->isFalcon();
    }

    public function canUpload(): bool
    {
        return in_array($this, [self::ClientOwner, self::ClientUploader], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::FalconAdmin => 'Falcon Admin',
            self::FalconStaff => 'Falcon Staff',
            self::ClientOwner => 'Client Owner',
            self::ClientUploader => 'Client Uploader',
            self::ClientViewer => 'Client Viewer',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $role) => [$role->value => $role->label()])
            ->all();
    }
}
