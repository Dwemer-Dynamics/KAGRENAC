<?php

/**
 * POST ui/profiles/delete: deletes a profile. Its NPCs return to the default profile, which always stays.
 */
declare(strict_types=1);

use Mod\Core\DbManager\Dao\ProfileDAO;
use Mod\Lib\ApiError;
use Mod\Lib\ApiReply;
use Mod\Lib\ApiRequest;
use Mod\Lib\Fields;

return function (ApiRequest $request): void {
    $profile = ProfileDAO::find($request->dashboardForm()->integer('id', 1, Fields::MAX_ID))
        ?? throw ApiError::notFound('This profile does not exist any more.');
    if ($profile->isDefault()) {
        throw ApiError::badRequest('The default profile can not be deleted.');
    }
    ProfileDAO::delete($profile);
    ApiReply::send([]);
};
