<?php

namespace Tests;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUpTheTestEnvironment(): void
    {
        parent::setUpTheTestEnvironment();

        $uses = array_flip(class_uses_recursive(static::class));
        if (isset($uses[DatabaseTransactions::class])) {
            foreach ($this->connectionsToTransact() as $name) {
                $connection = $this->app->make('db')->connection($name);
                if ($connection->transactionLevel() === 0) {
                    $connection->beginTransaction();
                    $this->beforeApplicationDestroyed(function () use ($connection) {
                        if ($connection->transactionLevel() > 0) {
                            $connection->rollBack();
                        }
                    });
                }
            }
        }
    }
}
