<?php

declare(strict_types=1);

namespace Lazerg\LaravelEnumPro\Attributes;

use Attribute;

/**
 * Sets the label of an enum case, in place of the headline made from its name.
 *
 * In a Laravel app the text also passes through the translator, so JSON translation files can
 * translate it.
 */
#[Attribute(Attribute::TARGET_CLASS_CONSTANT)]
final class Label
{
    public function __construct(
        public readonly string $text,
    ) {}
}
