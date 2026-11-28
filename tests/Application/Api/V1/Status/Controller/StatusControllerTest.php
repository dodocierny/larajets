<?php

declare(strict_types=1);

namespace Tests\Application\Api\V1\Status\Controller;

use Tests\TestCase;

class StatusControllerTest extends TestCase
{
    public function testStatusAnswersTheApplicationNameInTheEnvelope(): void
    {
        config(['app.name' => 'Larajets Test']);

        $response = $this->getJson('/api/v1/status');

        $response->assertOk();
        $response->assertExactJson([
            'data' => ['application' => 'Larajets Test'],
            'metadata' => ['status' => 'ok'],
        ]);
    }
}
