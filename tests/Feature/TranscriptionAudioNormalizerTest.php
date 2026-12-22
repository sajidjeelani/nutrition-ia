<?php

namespace Tests\Feature;

use App\Services\AI\AiPipelineException;
use App\Services\AI\OpenRouterTranscriptionService;
use App\Services\AI\TranscriptionAudioNormalizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class TranscriptionAudioNormalizerTest extends TestCase
{
    public function test_supported_files_and_other_models_keep_original_bytes(): void
    {
        $normalizer = app(TranscriptionAudioNormalizer::class);
        foreach (['wav', 'mp3', 'flac'] as $format) {
            $this->assertSame(['bytes' => 'original', 'format' => $format], $normalizer->prepare('original', $format, 'microsoft/mai-transcribe-2'));
        }
        $this->assertSame(['bytes' => 'original', 'format' => 'webm'], $normalizer->prepare('original', 'webm', 'openai/gpt-4o-transcribe'));
    }

    public function test_missing_converter_fails_before_any_provider_request(): void
    {
        Http::preventStrayRequests();
        config(['voice-poc.ffmpeg_binary' => base_path('missing-ffmpeg-binary')]);
        try {
            app(OpenRouterTranscriptionService::class)->transcribe(UploadedFile::fake()->createWithContent('test.webm', 'invalid'), 'microsoft/mai-transcribe-2');
            $this->fail('Expected conversion failure');
        } catch (AiPipelineException $error) {
            $this->assertSame('audio_conversion', $error->reason);
            $this->assertSame([], $error->diagnostics);
        }
        Http::assertNothingSent();
    }

    public function test_real_webm_is_converted_to_finalized_wav_before_exactly_one_mocked_transcription(): void
    {
        $binary = config('voice-poc.ffmpeg_binary');
        if (PHP_OS_FAMILY === 'Windows' && ! is_file($binary)) {
            $this->markTestSkipped('Install FFmpeg to run the local codec integration test.');
        }
        Http::preventStrayRequests();
        config(['voice-poc.openrouter.api_key' => 'test-only']);
        $fixture = new Process([$binary, '-hide_banner', '-loglevel', 'error', '-f', 'lavfi', '-i', 'sine=frequency=440:duration=0.25', '-c:a', 'libopus', '-f', 'webm', 'pipe:1']);
        $fixture->mustRun();
        $bytes = $fixture->getOutput();
        $this->assertSame("\x1a\x45\xdf\xa3", substr($bytes, 0, 4));
        Http::fake(['openrouter.ai/api/v1/audio/transcriptions' => Http::response(['text' => 'Mocked transcript; no paid request.'])]);
        $result = app(OpenRouterTranscriptionService::class)->transcribe(UploadedFile::fake()->createWithContent('browser.webm', $bytes), 'microsoft/mai-transcribe-2');
        $this->assertSame('Mocked transcript; no paid request.', $result['text']);
        Http::assertSentCount(1);
        Http::assertSent(function ($request) use ($bytes) {
            $converted = base64_decode($request['input_audio']['data']);
            $this->assertNotSame($bytes, $converted);
            $this->assertStringStartsWith('RIFF', $converted);
            $this->assertSame('WAVE', substr($converted, 8, 4));
            $this->assertSame(strlen($converted) - 8, unpack('V', substr($converted, 4, 4))[1]);
            $this->assertSame(strlen($converted) - 44, unpack('V', substr($converted, 40, 4))[1]);
            $this->assertSame(16000, unpack('V', substr($converted, 24, 4))[1]);
            return $request['input_audio']['format'] === 'wav' && $request['model'] === 'microsoft/mai-transcribe-2';
        });
    }
}
