<?php

namespace Tests\Unit\Services;

use App\Models\Symposium;
use App\Models\Work;
use App\Services\QrCode\WorkQrCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkQrCodeGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_generates_an_absolute_svg_url_using_the_immutable_work_uuid(): void
    {
        config(['app.url' => 'https://evento.simposio.local']);
        app('url')->forceRootUrl('https://evento.simposio.local');
        app('url')->forceScheme('https');
        $work = Work::factory()->for(Symposium::factory()->active())->create();
        $generator = app(WorkQrCodeGenerator::class);

        $this->assertSame('https://evento.simposio.local/avaliar/'.$work->uuid, $generator->url($work));
        $svg = $generator->svg($work);
        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);

        $originalUrl = $generator->url($work);
        $work->update(['title' => 'Título revisado']);
        $this->assertSame($originalUrl, $generator->url($work->fresh()));
    }
}
