<?php

declare(strict_types=1);

namespace In2code\Alternative\Domain\Service;

use In2code\Alternative\Utility\ConfigurationUtility;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Http\RequestFactory;

class ModelListService
{
    public const GROUP_LATEST = 'latest';
    public const GROUP_FLASH_LITE = 'flashLite';
    public const GROUP_FLASH = 'flash';
    public const GROUP_PRO = 'pro';
    public const GROUP_OTHER = 'other';

    private const API_URL = 'https://generativelanguage.googleapis.com/v1beta/models?pageSize=1000';
    private const METHOD = 'generateContent';
    private const CACHE_LIFETIME = 86400;
    private const REQUEST_TIMEOUT = 5;
    private const MINIMUM_GENERATION = 3;
    private const PATTERN_GENERATION = '~^gemini-(\d+)~';
    private const PATTERN_IMAGE_MODEL = '~image|banana~';
    private const PATTERN_EXCLUDED_TEXT_MODEL = '~image|banana|tts|transcribe|robotics|computer-use|customtools|omni|embedding|live|audio~';
    private const PREFIX_TEXT_MODEL = 'gemini-';
    private const SUFFIX_ALIAS = '-latest';
    private const GROUP_ORDER = [
        self::GROUP_FLASH_LITE,
        self::GROUP_FLASH,
        self::GROUP_PRO,
        self::GROUP_LATEST,
        self::GROUP_OTHER,
    ];

    public function __construct(
        private readonly RequestFactory $requestFactory,
        private readonly FrontendInterface $cache,
    ) {
    }

    /**
     * @return array<string, array<string, string>> group => [model value => label]
     */
    public function getGroupedModels(): array
    {
        $apiKey = ConfigurationUtility::getApiKey();
        $groupedModels = [];
        if ($apiKey !== '') {
            $groupedModels = $this->groupModels($this->getAvailableModels($apiKey));
        }
        return $groupedModels;
    }

    /**
     * @return array<string, string> model name => display name
     */
    protected function getAvailableModels(string $apiKey): array
    {
        $cacheIdentifier = 'in2code_ai_models_' . sha1(self::class . $apiKey);
        $models = $this->cache->get($cacheIdentifier);
        if (is_array($models) === false) {
            $models = $this->requestModels($apiKey);
            if ($models !== []) {
                $this->cache->set($cacheIdentifier, $models, [], self::CACHE_LIFETIME);
            }
        }
        return $models;
    }

    /**
     * @return array<string, string>
     */
    protected function requestModels(string $apiKey): array
    {
        $models = [];
        try {
            $response = $this->requestFactory->request(self::API_URL, 'GET', [
                'http_errors' => false,
                'timeout' => self::REQUEST_TIMEOUT,
                'headers' => ['x-goog-api-key' => $apiKey],
            ]);
            $data = json_decode($response->getBody()->getContents(), true);
            foreach ((array)($data['models'] ?? []) as $model) {
                $name = substr((string)($model['name'] ?? ''), strlen('models/'));
                if ($this->isSuitable($name, (array)($model['supportedGenerationMethods'] ?? []))) {
                    $models[$name] = (string)($model['displayName'] ?? $name);
                }
            }
        } catch (\Throwable) {
            $models = [];
        }
        return $models;
    }

    protected function isSuitable(string $name, array $methods): bool
    {
        $isImageModel = preg_match(self::PATTERN_IMAGE_MODEL, $name) === 1;
        $isSuitableType = ConfigurationUtility::GENERATES_IMAGES
            ? $isImageModel
            : str_starts_with($name, self::PREFIX_TEXT_MODEL)
                && preg_match(self::PATTERN_EXCLUDED_TEXT_MODEL, $name) === 0;
        return $isSuitableType
            && in_array(self::METHOD, $methods, true)
            && $this->isCurrentGeneration($name);
    }

    protected function isCurrentGeneration(string $name): bool
    {
        $isCurrent = true;
        if (preg_match(self::PATTERN_GENERATION, $name, $matches) === 1) {
            $isCurrent = (int)$matches[1] >= self::MINIMUM_GENERATION;
        }
        return $isCurrent;
    }

    /**
     * @param array<string, string> $models
     * @return array<string, array<string, string>>
     */
    protected function groupModels(array $models): array
    {
        uksort($models, static fn(string $first, string $second): int => strnatcasecmp($second, $first));
        $groups = array_fill_keys(self::GROUP_ORDER, []);
        foreach ($models as $name => $displayName) {
            $groups[$this->getGroup($name)][$name . ':' . self::METHOD] = $displayName . ' (' . $name . ')';
        }
        return array_filter($groups);
    }

    protected function getGroup(string $name): string
    {
        return match (true) {
            str_ends_with($name, self::SUFFIX_ALIAS) => self::GROUP_LATEST,
            str_contains($name, 'flash-lite') => self::GROUP_FLASH_LITE,
            str_contains($name, 'flash') => self::GROUP_FLASH,
            str_contains($name, 'pro') => self::GROUP_PRO,
            default => self::GROUP_OTHER,
        };
    }
}
