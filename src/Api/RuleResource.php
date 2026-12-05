<?php

declare(strict_types=1);

namespace ErnestDefoe\Pacer\Api;

use Carbon\Carbon;
use ErnestDefoe\Pacer\Rule;
use ErnestDefoe\Pacer\Rules;
use ErnestDefoe\Pacer\Start;
use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\AbstractDatabaseResource;
use Flarum\Api\Schema;
use Flarum\Discussion\Discussion;
use Flarum\Foundation\ValidationException;
use Flarum\Locale\TranslatorInterface;
use Flarum\Tags\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Tobyz\JsonApiServer\Context as BaseContext;

/**
 * The `pacer-rules` type, administrators only.
 *
 * GET    /api/pacer-rules       every rule, with its tag
 * POST   /api/pacer-rules       {tagId, includeChildren, max, periodHours, groupLimits}
 * PATCH  /api/pacer-rules/{id}  the same, except the tag
 * DELETE /api/pacer-rules/{id}
 *
 * @extends AbstractDatabaseResource<Rule>
 */
class RuleResource extends AbstractDatabaseResource
{
    public const MAX_DISCUSSIONS = 1000;

    public const MAX_PERIOD_HOURS = 8760;

    public function __construct(private readonly Rules $rules, private readonly TranslatorInterface $translator)
    {
    }

    public function type(): string
    {
        return 'pacer-rules';
    }

    public function model(): string
    {
        return Rule::class;
    }

    /** @param Builder<Rule> $query */
    public function scope(Builder $query, BaseContext $context): void
    {
        $query->orderBy('id');
    }

    public function endpoints(): array
    {
        return [
            Endpoint\Index::make()->admin()->defaultInclude(['tag']),
            Endpoint\Create::make()->authenticated()->admin()->defaultInclude(['tag']),
            Endpoint\Update::make()->authenticated()->admin()->defaultInclude(['tag']),
            Endpoint\Delete::make()->authenticated()->admin(),
        ];
    }

    public function fields(): array
    {
        return [
            Schema\Integer::make('tagId')
                ->property('tag_id')
                ->requiredOnCreate()
                ->writableOnCreate()
                ->rule('exists:tags,id')
                ->rule('unique:pacer_rules,tag_id'),
            Schema\Boolean::make('includeChildren')
                ->property('include_children')
                ->writable(),
            Schema\Integer::make('max')
                ->property('max_discussions')
                ->requiredOnCreate()
                ->writable()
                ->min(0)
                ->max(self::MAX_DISCUSSIONS),
            Schema\Integer::make('periodHours')
                ->property('period_hours')
                ->requiredOnCreate()
                ->writable()
                ->min(1)
                ->max(self::MAX_PERIOD_HOURS),
            Schema\Arr::make('groupLimits')
                ->writable()
                ->get(fn (Rule $rule): array => $rule->group_limits ?? [])
                ->set(function (Rule $rule, mixed $value): void {
                    $rule->group_limits = $this->groupLimits($value);
                }),
            Schema\Relationship\ToOne::make('tag')
                ->type('tags')
                ->includable(),
        ];
    }

    /** @param Context $context */
    public function created(object $model, BaseContext $context): ?object
    {
        $this->backfill($model);
        $this->rules->forget();

        return $model;
    }

    /** @param Context $context */
    public function updated(object $model, BaseContext $context): ?object
    {
        $this->rules->forget();

        return $model;
    }

    /** @param Context $context */
    public function deleted(object $model, BaseContext $context): void
    {
        $this->rules->forget();
    }

    /**
     * A new rule starts from what members already posted in its window, so turning it on does
     * not hand everyone a fresh allowance. One INSERT … SELECT.
     */
    private function backfill(Rule $rule): void
    {
        $tagIds = [$rule->tag_id];
        if ($rule->include_children) {
            $tagIds = [...$tagIds, ...array_map('intval', Tag::query()->where('parent_id', $rule->tag_id)->pluck('id')->all())];
        }

        $since = Carbon::now()->subHours($rule->period_hours);
        $source = Discussion::query()
            ->whereNotNull('user_id')
            ->where('created_at', '>', $since)
            ->whereExists(fn (QueryBuilder $query) => $query->selectRaw('1')
                ->from('discussion_tag')
                ->whereColumn('discussion_tag.discussion_id', 'discussions.id')
                ->whereIn('discussion_tag.tag_id', $tagIds))
            ->toBase()
            ->select(['user_id'])
            ->selectRaw('? as rule_id', [$rule->id])
            ->addSelect('id')
            ->selectRaw('? as paid', [false])
            ->addSelect('created_at');

        Start::query()->insertUsing(['user_id', 'rule_id', 'discussion_id', 'paid', 'created_at'], $source);
    }

    /** @return list<array{groupId: int, max: int|null, periodHours: int}> */
    private function groupLimits(mixed $value): array
    {
        if ($value === null) {
            return [];
        }
        if (! is_array($value) || count($value) > 50) {
            throw new ValidationException(['groupLimits' => $this->translator->trans('ernestdefoe-pacer.api.invalid_group_limits')]);
        }

        $out = [];
        foreach ($value as $row) {
            $group = is_array($row) ? ($row['groupId'] ?? null) : null;
            $max = is_array($row) ? ($row['max'] ?? null) : null;
            $period = is_array($row) ? ($row['periodHours'] ?? null) : null;

            if (! is_numeric($group)
                || ($max !== null && (! is_numeric($max) || $max < 0 || $max > self::MAX_DISCUSSIONS))
                || ! is_numeric($period) || $period < 1 || $period > self::MAX_PERIOD_HOURS) {
                throw new ValidationException(['groupLimits' => $this->translator->trans('ernestdefoe-pacer.api.invalid_group_limits')]);
            }

            $out[(int) $group] = ['groupId' => (int) $group, 'max' => $max === null ? null : (int) $max, 'periodHours' => (int) $period];
        }

        return array_values($out);
    }
}
