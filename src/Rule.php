<?php

declare(strict_types=1);

namespace ErnestDefoe\Pacer;

use Flarum\Database\AbstractModel;
use Flarum\Tags\Tag;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * How many new discussions a member may start in a tag (and, if set, its child tags) in a
 * rolling window. group_limits overrides it for groups; the most generous one a member has wins.
 *
 * @property int $id
 * @property int $tag_id
 * @property bool $include_children
 * @property int $max_discussions
 * @property int $period_hours
 * @property list<array{groupId: int, max: int|null, periodHours: int}>|null $group_limits
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property Tag|null $tag
 */
class Rule extends AbstractModel
{
    protected $table = 'pacer_rules';

    public $timestamps = true;

    protected $casts = [
        'id' => 'integer',
        'tag_id' => 'integer',
        'include_children' => 'boolean',
        'max_discussions' => 'integer',
        'period_hours' => 'integer',
        'group_limits' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /** @return BelongsTo<Tag, $this> */
    public function tag(): BelongsTo
    {
        return $this->belongsTo(Tag::class);
    }
}
