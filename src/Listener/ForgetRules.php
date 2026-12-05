<?php

declare(strict_types=1);

namespace ErnestDefoe\Pacer\Listener;

use ErnestDefoe\Pacer\Rules;

/** A tag was saved or deleted: which tags a rule covers may have changed. */
class ForgetRules
{
    public function __construct(private readonly Rules $rules)
    {
    }

    public function handle(object $event): void
    {
        $this->rules->forget();
    }
}
