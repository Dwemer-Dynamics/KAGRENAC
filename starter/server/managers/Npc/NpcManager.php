<?php

/**
 * Changes NPCs from the dashboard.
 */
declare(strict_types=1);

namespace Mod\Managers\Npc;

use Mod\Core\DbManager\Dao\NpcDAO;
use Mod\Core\DbManager\Dao\ProfileDAO;
use Mod\Core\Entities\System\Npc;
use Mod\Lib\ApiError;

final class NpcManager {
    public const MAX_PORTRAIT_BYTES = 5242880;
    private const PORTRAIT_TYPES = ['image/png', 'image/jpeg', 'image/webp'];

    /** Returns an NPC, or refuses the request when it is gone. */
    public static function get(int $id): Npc {
        return NpcDAO::find($id) ?? throw ApiError::notFound('This NPC does not exist any more.');
    }

    /** Stores what the player wrote about an NPC. */
    public static function describe(int $id, string $biography, string $personality, ?int $profileId): void {
        $npc = self::get($id);
        $profile = $profileId === null ? null : ProfileDAO::find($profileId);
        if ($profileId !== null && $profile === null) {
            throw ApiError::badRequest('This profile does not exist any more.');
        }
        $npc->describe($biography, $personality, $profile);
        NpcDAO::save($npc);
    }

    /** Stores a portrait. The type comes from the picture itself, never from the browser. */
    public static function savePortrait(int $id, string $image): void {
        $size = @getimagesizefromstring($image);
        if ($size === false || !in_array($size['mime'], self::PORTRAIT_TYPES, true)) {
            throw ApiError::badRequest('The portrait must be a PNG, JPEG or WebP picture.');
        }
        NpcDAO::savePortrait((int) self::get($id)->id(), $size['mime'], $image);
    }
}
