<?php

/**
 * Reads and writes profiles.
 */
declare(strict_types=1);

namespace Mod\Core\DbManager\Dao;

use Mod\Core\Entities\System\Profile;

final class ProfileDAO extends AbstractDAO {
    /**
     * Returns every profile, the default first.
     *
     * @return list<Profile>
     */
    public static function all(): array {
        return self::entities()->getRepository(Profile::class)->findBy([], ['isDefault' => 'DESC', 'name' => 'ASC']);
    }

    /** Returns one profile, or null. */
    public static function find(int $id): ?Profile {
        return self::entities()->find(Profile::class, $id);
    }

    /** Stores a new or changed profile. */
    public static function save(Profile $profile): void {
        self::entities()->persist($profile);
        self::entities()->flush();
    }

    /** Deletes a profile and its settings. NPCs that used it return to the default profile. */
    public static function delete(Profile $profile): void {
        self::sql()->transactional(function () use ($profile): void {
            self::sql()->executeStatement("DELETE FROM settings WHERE scope = 'profile' AND scope_id = ?", [$profile->id()]);
            self::entities()->remove($profile);
            self::entities()->flush();
        });
    }
}
