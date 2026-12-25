<?php

/**
 * The settings that apply to one NPC. The most specific choice wins: NPC, then profile, then everyone, then default.
 */
declare(strict_types=1);

namespace Mod\Managers\Config;

use Mod\Core\DbManager\Dao\ConnectorDAO;
use Mod\Core\DbManager\Dao\ProfileDAO;
use Mod\Core\DbManager\Dao\SettingDAO;
use Mod\Core\DbManager\Database;
use Mod\Core\Entities\System\Npc;
use Mod\Lib\ApiError;
use Mod\Lib\Fields;

final class Settings {
    /** @param array<string, mixed> $values One value for every known setting. */
    private function __construct(private readonly array $values) {
    }

    /** Returns the settings for one NPC, or the global ones when no NPC is given. */
    public static function resolve(?Npc $npc = null): self {
        if ($npc === null) {
            return new self(SettingDAO::forScopes(null, null)['global'] + SettingRegistry::defaults());
        }
        $profile = $npc->profile() ?? ProfileDAO::all()[0];
        $stored = SettingDAO::forScopes($profile->id(), $npc->id());

        return new self($stored['npc'] + $stored['profile'] + $stored['global'] + SettingRegistry::defaults());
    }

    /** Returns one value. */
    public function get(string $name): mixed {
        return $this->values[$name];
    }

    /**
     * Returns what a settings form shows: each setting with its current value and whether this scope chose it itself.
     *
     * @return array<string, array<string, array<string, mixed>>> Settings by group and name.
     */
    public static function editor(string $scope, int $profileId, int $npcId): array {
        $stored = SettingDAO::forScopes($profileId, $npcId);
        $values = match ($scope) {
            'global' => $stored['global'],
            'profile' => $stored['profile'] + $stored['global'],
            'npc' => $stored['npc'] + $stored['profile'] + $stored['global'],
        } + SettingRegistry::defaults();
        $groups = [];
        foreach (SettingRegistry::forScope($scope) as $name => $setting) {
            $groups[$setting['group']][$name] = $setting + ['value' => $values[$name], 'own' => array_key_exists($name, $stored[$scope])];
        }

        return $groups;
    }

    /**
     * Checks and stores the values of one settings form. A null value removes the choice, so the wider one applies.
     *
     * @param Fields $form Values by setting name.
     * @param list<string> $names The settings the form holds.
     */
    public static function save(string $scope, int $scopeId, Fields $form, array $names): void {
        $known = SettingRegistry::forScope($scope);
        $values = [];
        foreach ($names as $name) {
            if (!isset($known[$name])) {
                throw ApiError::badRequest("Unknown setting: {$name}.");
            }
            $value = $form->has($name) ? self::read($form, $name, $known[$name]) : null;
            // Storing a default for everyone would keep it when a later version improves that default.
            $values[$name] = $scope === 'global' && $value === $known[$name]['default'] ? null : $value;
        }
        Database::transaction(function () use ($scope, $scopeId, $values): void {
            foreach ($values as $name => $value) {
                $value === null ? SettingDAO::remove($scope, $scopeId, $name) : SettingDAO::put($scope, $scopeId, $name, $value);
            }
        });
    }

    /** Reads one value with the checks of its type. */
    private static function read(Fields $form, string $name, array $setting): mixed {
        if ($setting['type'] === 'connector') {
            $id = $form->integer($name, 1, Fields::MAX_ID);
            if (ConnectorDAO::find($id)?->kind() !== $setting['kind']) {
                throw ApiError::badRequest("{$setting['label']}: this connector does not exist.");
            }

            return $id;
        }

        return match ($setting['type']) {
            'text' => $form->text($name, $setting['max'], false),
            'long_text' => $form->text($name, $setting['max'], false, true),
            'number' => $form->integer($name, $setting['min'], $setting['max']),
            'toggle' => $form->boolean($name),
            'names' => $form->names($name, 40),
        };
    }
}
