<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HistoVisionTest extends TestCase
{
    public function test_all_public_pages_and_figures(): void
    {
        $this->withoutVite();
        foreach (['beranda', 'klasifikasi', 'model', 'evaluasi', 'tentang'] as $name) {
            $this->get(route($name))->assertOk()->assertSee('HistoVision');
        }
        $figures = config('figures');
        $this->assertCount(count(glob(base_path('../figures/*.png'))), $figures);
        foreach ($figures as $id => $info) {
            $this->assertFileExists(base_path("../figures/{$id}.png"));
        }
        $this->get('/grafik/cm_Ensemble')->assertOk()->assertHeader('content-type', 'image/png');
        $this->get('/grafik/unknown')->assertNotFound();
    }

    private function sample(): UploadedFile
    {
        return new UploadedFile(public_path('samples/colonca439.jpeg'), 'colonca439.jpeg', 'image/jpeg', null, true);
    }

    public function test_invalid_files_and_unknown_models_are_rejected_locally(): void
    {
        Http::preventStrayRequests();
        $this->postJson('/klasifikasi', [])->assertJsonValidationErrors(['image', 'model']);
        $this->postJson('/klasifikasi', ['image' => $this->sample(), 'model' => 'unknown'])
            ->assertJsonValidationErrors('model');
        $this->postJson('/klasifikasi', ['image' => UploadedFile::fake()->createWithContent('image.jpg', 'invalid'), 'model' => 'Ensemble'])
            ->assertJsonValidationErrors('image');
        $this->postJson('/klasifikasi', ['image' => UploadedFile::fake()->create('large.jpg', 5121), 'model' => 'ResNet50'])
            ->assertJsonValidationErrors('image');
        Http::assertNothingSent();
    }

    public function test_unavailable_service_reports_error_without_predictions(): void
    {
        Http::fake(['*' => Http::failedConnection()]);
        $this->postJson('/klasifikasi', ['image' => $this->sample(), 'model' => 'Ensemble'])
            ->assertStatus(503)->assertJsonMissingPath('scores');
    }

    public function test_invalid_output_is_not_shown_as_prediction(): void
    {
        Http::fake(['*' => Http::response([])]);
        $this->postJson('/klasifikasi', ['image' => $this->sample(), 'model' => 'ResNet50'])
            ->assertStatus(502)->assertJsonMissingPath('winner');
    }
}
