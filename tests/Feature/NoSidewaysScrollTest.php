<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Phones widen the page to fit anything wider than the screen and then let it
 * pan sideways. The guard is a CSS rule on <body> (resources/css/app.css), and
 * the server serves only the committed build, so check the built stylesheet
 * still carries it.
 */
class NoSidewaysScrollTest extends TestCase
{
    public function test_the_built_stylesheet_clips_sideways_overflow_on_the_body(): void
    {
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));

        $this->assertStringContainsString('html,body{overflow-x:clip}', $css);
        $this->assertStringContainsString('@supports not (overflow-x:clip){body{overflow-x:hidden}}', $css);
    }
}
