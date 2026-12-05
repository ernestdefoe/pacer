<?php

declare(strict_types=1);

namespace ErnestDefoe\Pacer\Listener;

use ErnestDefoe\Pacer\Event\ItemCreated;
use ErnestDefoe\Pacer\Job\SendItemCreatedNotification;
use Illuminate\Contracts\Queue\Queue;

/** Hands the new item's notification to the queue, off the request. */
class QueueItemNotification
{
    public function __construct(private readonly Queue $queue)
    {
    }

    public function handle(ItemCreated $event): void
    {
        $this->queue->push(new SendItemCreatedNotification($event->item->id));
    }
}
