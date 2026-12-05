<?php

declare(strict_types=1);

namespace ErnestDefoe\Pacer;

use ErnestDefoe\Pacer\Credits\CreditBank;
use ErnestDefoe\Pacer\Credits\NoCredits;
use Flarum\Foundation\AbstractServiceProvider;

class PacerServiceProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        // One per request: the rules memo, and what is waiting to be settled.
        $this->container->singleton(Rules::class);
        $this->container->singleton(Pending::class);
        $this->container->singleton(CreditBank::class, NoCredits::class);
    }
}
