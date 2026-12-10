<?php

declare(strict_types=1);

namespace In2code\Alternative\Domain\Repository\Llm;

final class GenericProvider implements ProviderInterface
{
    public static function getProviderName(): string
    {
        return '';
    }

    public static function getApiKeyEnvironmentVariable(): string
    {
        return '';
    }

    public static function getModelEnvironmentVariable(): string
    {
        return '';
    }

    public static function getDefaultModel(): string
    {
        return '';
    }

    public static function getUnsupportedSettings(string $model): array
    {
        return [];
    }
}
