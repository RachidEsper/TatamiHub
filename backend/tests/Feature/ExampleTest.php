<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /** La raíz redirige al listado de clases. */
    public function test_root_redirects_to_classes(): void
    {
        $this->get('/')->assertRedirect('/clases');
    }
}
