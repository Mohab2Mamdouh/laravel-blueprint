<?php

namespace BlueprintPhp\Laravel\Tests;

use BlueprintPhp\Laravel\Helpers\LogHelper;
use BlueprintPhp\Laravel\Http\Middleware\Localize;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;

class LocalizeAndLoggingTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('auth.guards.api', ['driver' => 'session', 'provider' => 'users']);
        $app['config']->set('app.locale', 'ar'); // the fallback, distinct from Request::create's default en-us
        $app['config']->set('blueprint.supported_locales', ['en', 'ar', 'pt-BR']);
    }

    public static function acceptLanguageHeaders(): array
    {
        return [
            'exact' => ['en', 'en'],
            'region subtag' => ['en-GB', 'en'],
            'quality order' => ['fr;q=0.9,en;q=0.8,ar;q=0.5', 'en'],
            'region-specific supported locale' => ['pt-BR,pt;q=0.9', 'pt-BR'],
            'unsupported falls back to app.locale' => ['fr-FR,de;q=0.9', 'ar'],
            'missing falls back to app.locale' => ['', 'ar'],
        ];
    }

    #[Test]
    #[DataProvider('acceptLanguageHeaders')]
    public function localize_negotiates_the_accept_language_header(string $header, string $expected): void
    {
        $request = Request::create('/api/v1/x');
        $header === ''
            ? $request->headers->remove('Accept-Language')
            : $request->headers->set('Accept-Language', $header);

        (new Localize)->handle($request, fn () => response('ok'));

        $this->assertSame($expected, app()->getLocale());
    }

    #[Test]
    public function a_null_trace_limit_keeps_the_full_trace(): void
    {
        config(['blueprint.logging.max_trace_length' => null]);
        $exception = new RuntimeException('boom');

        Log::shouldReceive('error')->once()->withArgs(
            fn (string $message, array $context) => $context['trace'] === $exception->getTraceAsString()
        );

        LogHelper::exception('Test', $exception);
    }

    #[Test]
    public function the_trace_is_truncated_at_the_configured_limit(): void
    {
        config(['blueprint.logging.max_trace_length' => 10]);

        $exception = new RuntimeException('boom');

        Log::shouldReceive('error')->once()->withArgs(
            fn (string $message, array $context) => $context['trace'] === substr($exception->getTraceAsString(), 0, 10).' …[truncated]'
        );

        LogHelper::exception('Test', $exception);
    }

    #[Test]
    public function native_uuid_and_foreign_id_columns_are_not_shadowed_by_macros(): void
    {
        Schema::create('things', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->nullable();
            $table->foreignId('owner_id')->nullable();
        });

        $this->assertTrue(Schema::hasColumns('things', ['public_id', 'owner_id']));
    }
}
