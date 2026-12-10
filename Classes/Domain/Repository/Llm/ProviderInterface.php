<?php

declare(strict_types=1);

namespace In2code\Alternative\Domain\Repository\Llm;

// Optional for LLM repositories; static, because the settings are resolved while the repository is created
interface ProviderInterface
{
    public static function getProviderName(): string;

    public static function getApiKeyEnvironmentVariable(): string;

    public static function getModelEnvironmentVariable(): string;

    public static function getDefaultModel(): string;

    /**
     * @return string[] keys of settings that are not used with the given model
     */
    public static function getUnsupportedSettings(string $model): array;
}
