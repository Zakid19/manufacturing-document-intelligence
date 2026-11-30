<?php

namespace App\Providers;

use App\Models\Document;
use App\Models\User;
use App\Modules\AI\Contracts\AIProviderInterface;
use App\Modules\AI\Providers\GroqProvider;
use App\Modules\AI\Providers\MockProvider;
use App\Modules\Processing\Contracts\DocumentProcessingExecutor;
use App\Modules\Processing\Services\DocumentProcessingPipelineExecutor;
use App\Policies\DocumentPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        /*
         * AI Provider binding.
         */
        $this->app->singleton(
            AIProviderInterface::class,
            function ($app): AIProviderInterface {
                $provider = config('ai.default');

                return match ($provider) {
                    'groq' => $app->make(GroqProvider::class),
                    'mock' => $app->make(MockProvider::class),

                    default => throw new InvalidArgumentException(
                        "Unsupported AI provider: {$provider}"
                    ),
                };
            }
        );

        /*
         * Document Processing Executor binding.
         */
        $this->app->bind(
            DocumentProcessingExecutor::class,
            DocumentProcessingPipelineExecutor::class
        );
    }

    public function boot(): void
    {
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
    }
}
