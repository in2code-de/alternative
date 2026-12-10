<?php

declare(strict_types=1);

namespace In2code\Alternative\Domain\Repository\Llm;

// Optional for LLM repositories: offers the available models as a select box in the settings module
interface ModelListProviderInterface
{
    /**
     * @return array<string, array<string, string>> group => [model value => label]
     */
    public function getAvailableModels(string $apiKey): array;
}
