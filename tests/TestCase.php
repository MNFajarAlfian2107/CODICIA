<?php
namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;

abstract class TestCase extends BaseTestCase
{
    // Tanpa RefreshDatabase/Mockery (paket mockery tidak ada di vendor): migrasi manual per tes.
    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('migrate:fresh', ['--force' => true]);
    }

    protected function seedStore(): void
    {
        Artisan::call('db:seed', ['--force' => true]);
    }
}
