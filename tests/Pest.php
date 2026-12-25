<?php

declare(strict_types=1);

use Tests\TestCase;

/*
 * Unit tests run without Laravel. Feature tests boot an app through Orchestra Testbench, for
 * the translator and Artisan.
 */
uses(TestCase::class)->in('Feature');
