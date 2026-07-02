<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('invoice.fake_external_clients', true);
        config()->set('invoice.timezone', 'Europe/Istanbul');
        config()->set('invoice.run_time', '09:00');
        config()->set('invoice.parasut.client_id', 'parasut-client');
        config()->set('invoice.parasut.client_secret', 'parasut-secret');
        config()->set('invoice.parasut.redirect_uri', 'https://invoices.example.com/oauth/parasut/callback');
        config()->set('invoice.google.client_id', 'google-client');
        config()->set('invoice.google.client_secret', 'google-secret');
        config()->set('invoice.google.redirect_uri', 'https://invoices.example.com/oauth/google/callback');
        config()->set('invoice.google.gmail_sender_email', 'sender@example.com');
    }
}
