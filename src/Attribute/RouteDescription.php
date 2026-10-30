<?php

namespace Wexample\SymfonyHelpers\Attribute;

use Attribute;

/**
 * What a route is for, in one sentence, in english: whoever lists the
 * routes — an agent looking for a page (`list_pages`), a documentation of
 * the application — reads it rather than guessing from a route's name.
 *
 *     #[RouteDescription('The models the manager runs, with their state.')]
 *     #[Route(path: '', name: self::ROUTE_INDEX)]
 *     public function index(): Response
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class RouteDescription
{
    public function __construct(
        public string $description,
    ) {
    }
}
