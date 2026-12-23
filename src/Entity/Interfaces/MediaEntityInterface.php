<?php

namespace Wexample\SymfonyHelpers\Entity\Interfaces;

/**
 * A file of the application's media library, as a package not depending on
 * the library points at one — the picture a page is shared with. Resolved to
 * symfony-media's Media by the library itself (`resolve_target_entities`).
 */
interface MediaEntityInterface extends AbstractEntityInterface
{
}
