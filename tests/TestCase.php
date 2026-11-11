<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Creates the application, refusing to continue unless it uses the
     * isolated in-memory test database and in-memory mailer configured in
     * phpunit.xml.
     *
     * RefreshDatabase runs `migrate:fresh`, which drops every table, and a
     * real mailer would send the tests' emails through Gmail. If environment
     * variables from the shell ever pointed the tests at the development
     * database or mail server, this stops the run before anything happens.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = (string) $app['config']->get('database.default');
        $settings = (array) $app['config']->get("database.connections.{$connection}");
        $mailer = (string) $app['config']->get('mail.default');

        $isIsolated = $app->environment('testing')
            && ($settings['driver'] ?? null) === 'sqlite'
            && ($settings['database'] ?? null) === ':memory:'
            && blank($settings['url'] ?? null)
            && $mailer === 'array';

        if (! $isIsolated) {
            throw new RuntimeException(sprintf(
                'Refusing to run the tests: they must use the in-memory SQLite database and the array mailer from phpunit.xml, but the environment is [%s], the database connection is [%s] and the mailer is [%s]. Check for APP_ENV, DB_* or MAIL_* variables set in the shell.',
                $app->environment(),
                $connection,
                $mailer,
            ));
        }

        return $app;
    }
}
