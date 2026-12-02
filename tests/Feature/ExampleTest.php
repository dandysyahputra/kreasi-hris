<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class ExampleTest extends TestCase
{
    public function test_landing_page_renders_for_guests(): void
    {
        $this->get('/')->assertOk();
    }
}
