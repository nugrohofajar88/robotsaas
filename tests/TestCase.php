<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Test tidak boleh memanggil API eksternal: paksa gagal cepat bila ada
        // request HTTP yang belum di-fake (cegah tes lambat/flaky & efek samping).
        Http::preventStrayRequests();
    }
}
