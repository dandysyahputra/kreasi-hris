<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class)->in('Feature', 'Unit', 'Architecture', 'Browser');
uses(RefreshDatabase::class)->in('Feature', 'Browser');
