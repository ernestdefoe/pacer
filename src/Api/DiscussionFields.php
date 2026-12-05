<?php

declare(strict_types=1);

namespace ErnestDefoe\Pacer\Api;

use Flarum\Api\Schema;

/**
 * pacerUseCredit: sent by the composer when a member at their limit chooses to spend a credit.
 * Read by Listener\CheckTags from the request; never stored or shown.
 */
class DiscussionFields
{
    /** @return list<Schema\Boolean> */
    public function __invoke(): array
    {
        return [
            Schema\Boolean::make('pacerUseCredit')
                ->writable()
                ->visible(false)
                ->set(fn (): null => null),
        ];
    }
}
