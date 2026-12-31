<?php

namespace App\Enums;

enum FamilyRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Member = 'member';
    case Viewer = 'viewer';

    public function canManageFamily(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }

    public function canWrite(): bool
    {
        return in_array($this, [self::Owner, self::Admin, self::Member], true);
    }

    public function canDelete(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }
}
