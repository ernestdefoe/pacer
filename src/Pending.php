<?php

declare(strict_types=1);

namespace ErnestDefoe\Pacer;

use Flarum\Discussion\Discussion;
use Illuminate\Contracts\Cache\Lock;
use WeakMap;

/**
 * Between "allowed" (Saving) and "saved" (Started / DiscussionWasTagged), within one request:
 * the credits to spend once the discussion is really there, and the member's lock.
 */
class Pending
{
    /** @var WeakMap<Discussion, array{spend: list<list<int>>, lock: Lock|null}> */
    private WeakMap $items;

    public function __construct()
    {
        $this->items = new WeakMap();
    }

    /** @param list<list<int>> $spend one entry per credit, each the tags it may be spent for */
    public function put(Discussion $discussion, array $spend, ?Lock $lock): void
    {
        $this->items[$discussion] = ['spend' => $spend, 'lock' => $lock];
    }

    /** @return array{spend: list<list<int>>, lock: Lock|null}|null */
    public function pull(Discussion $discussion): ?array
    {
        $item = $this->items[$discussion] ?? null;
        unset($this->items[$discussion]);

        return $item;
    }
}
