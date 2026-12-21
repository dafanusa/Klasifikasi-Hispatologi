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

    public function test_classification_uses_original_jpegs_even_when_browser_accepts_webp(): void
    {
        config(['inference.driver' => 'browser']);
        Http::preventStrayRequests();
        $this->postJson('/klasifikasi', ['image' => $this->sample(), 'model' => 'ResNet50'])->assertNotFound();
        Http::assertNothingSent();
        $page = $this->withoutVite()->get('/klasifikasi')->assertOk()
            ->assertSee('TensorFlow.js')->assertSee('data-model-base')->assertDontSee('Hugging Face Spaces');
        foreach (['colonca439', 'colonn133', 'lungaca2721', 'lungn1922', 'lungscc1267'] as $id) {
            $url = route('sampel', $id);
            $page->assertSee('src="'.$url.'"', false);
            $response = $this->get($url, ['Accept' => 'image/avif,image/webp,image/*,*/*;q=0.8'])
                ->assertOk()->assertHeader('Content-Type', 'image/jpeg');
            $this->assertTrue($response->headers->hasCacheControlDirective('no-transform'));
            $this->assertFileEquals(public_path("samples/{$id}.jpeg"), $response->getFile()->getPathname());
        }
        $this->get('/sampel/colonn2794')->assertNotFound();
    }

    private function sample(): UploadedFile
    {
        return new UploadedFile(public_path('samples/colonca439.jpeg'), 'colonca439.jpeg', 'image/jpeg', null, true);
    }

    public function test_invalid_files_and_unknown_models_are_rejected_locally(): void
    {
        config(['inference.driver' => 'server']);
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
        config(['inference.driver' => 'server']);
        Http::fake(['*' => Http::failedConnection()]);
        $this->postJson('/klasifikasi', ['image' => $this->sample(), 'model' => 'Ensemble'])
            ->assertStatus(503)->assertJsonMissingPath('scores');
    }

    public function test_invalid_output_is_not_shown_as_prediction(): void
    {
        config(['inference.driver' => 'server']);
        Http::fake(['*' => Http::response([])]);
        $this->postJson('/klasifikasi', ['image' => $this->sample(), 'model' => 'ResNet50'])
            ->assertStatus(502)->assertJsonMissingPath('winner');
    }

    public function test_private_space_receives_the_image_and_server_credentials(): void
    {
        $key = str_repeat('a', 64);
        config(['inference.driver' => 'server', 'inference.url' => 'https://demo-histovision.hf.space/',
            'inference.key' => $key, 'inference.hf_token' => 'test-token']);
        $this->withoutVite()->get('/klasifikasi')->assertSee('Hugging Face Spaces')
            ->assertDontSee('test-token')->assertDontSee($key);
        Http::fake(['*' => Http::response([
            'model' => 'Ensemble', 'ms' => 150,
            'probabilities' => ['colon_aca' => 1, 'colon_n' => 0, 'lung_aca' => 0, 'lung_n' => 0, 'lung_scc' => 0],
        ])]);
        $this->postJson('/klasifikasi', ['image' => $this->sample(), 'model' => 'Ensemble'])
            ->assertOk()->assertJsonPath('winner', 'colon_aca')
            ->assertDontSee('test-token')->assertDontSee($key);
        Http::assertSent(fn ($request) => $request->url() === 'https://demo-histovision.hf.space/predict/Ensemble'
            && $request->hasHeader('X-HF-Authorization', 'Bearer test-token')
            && $request->hasHeader('X-Inference-Key', $key)
            && $request->body() === $this->sample()->get());
    }

    public function test_incomplete_or_invalid_remote_configuration_sends_nothing(): void
    {
        Http::preventStrayRequests();
        config(['inference.driver' => 'server', 'inference.key' => str_repeat('b', 64), 'inference.hf_token' => 'test-token']);
        foreach (['', 'http://demo.hf.space', 'https://demo.hf.space.example.org'] as $url) {
            config(['inference.url' => $url]);
            $this->postJson('/klasifikasi', ['image' => $this->sample(), 'model' => 'ResNet50'])->assertStatus(503);
        }
        config(['inference.url' => 'https://demo.hf.space', 'inference.hf_token' => '']);
        $this->postJson('/klasifikasi', ['image' => $this->sample(), 'model' => 'ResNet50'])->assertStatus(503);
        Http::assertNothingSent();
    }
}
