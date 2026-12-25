<?php

/**
 * POST ui/profiles/save: adds a profile or changes its name and note.
 */
declare(strict_types=1);

use Mod\Core\DbManager\Dao\ProfileDAO;
use Mod\Core\Entities\System\Profile;
use Mod\Lib\ApiError;
use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Lib\Fields;

return function (ApiRequest $request): void {
    $form = $request->dashboardForm();
    $id = $form->optionalInteger('id', 1, Fields::MAX_ID);
    $name = $form->text('name', 80);
    foreach (ProfileDAO::all() as $other) {
        if ($other->id() !== $id && $other->name() === $name) {
            throw ApiError::badRequest('Another profile already has this name.');
        }
    }
    $profile = $id === null ? new Profile() : ProfileDAO::find($id) ?? throw ApiError::notFound('This profile does not exist any more.');
    $profile->describe($name, $form->text('description', 400, false));
    ProfileDAO::save($profile);
    ApiReply::send(['id' => $profile->id()]);
};
