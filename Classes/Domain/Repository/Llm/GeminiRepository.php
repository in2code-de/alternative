<?php

declare(strict_types=1);

namespace In2code\Alternative\Domain\Repository\Llm;

use In2code\Alternative\Domain\Service\GeminiModelListService;
use In2code\Alternative\Exception\ApiException;
use In2code\Alternative\Exception\ConfigurationException;
use In2code\Alternative\Utility\ConfigurationUtility;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Resource\File;

class GeminiRepository extends AbstractRepository implements
    RepositoryInterface,
    ProviderInterface,
    ModelListProviderInterface
{
    private const PROVIDER_NAME = 'Gemini';
    private const ENVIRONMENT_API_KEY = 'GOOGLE_API_KEY';
    private const ENVIRONMENT_MODEL = 'GOOGLE_GEMINI_MODEL';
    private const DEFAULT_MODEL = 'gemini-3.5-flash-lite:generateContent';
    private const SETTING_THINKING_LEVEL = 'thinkingLevel';
    private const PATTERN_MODEL_GENERATION = '~^gemini-(\d+)~';
    private const MINIMUM_MODEL_GENERATION_WITH_THINKING_LEVEL = 3;

    private string $apiKey;
    private string $apiUrl = 'https://generativelanguage.googleapis.com/v1beta/models/';
    private string $model;
    private ?GeminiModelListService $modelListService = null;

    public function __construct(
        protected RequestFactory $requestFactory,
    ) {
        parent::__construct($requestFactory);
        $this->apiKey = ConfigurationUtility::getApiKey();
        $this->model = ConfigurationUtility::getModel();
    }

    // Method injection keeps the constructor compatible for classes extending this repository
    public function injectModelListService(GeminiModelListService $modelListService): void
    {
        $this->modelListService = $modelListService;
    }

    public static function getProviderName(): string
    {
        return self::PROVIDER_NAME;
    }

    public static function getApiKeyEnvironmentVariable(): string
    {
        return self::ENVIRONMENT_API_KEY;
    }

    public static function getModelEnvironmentVariable(): string
    {
        return self::ENVIRONMENT_MODEL;
    }

    public static function getDefaultModel(): string
    {
        return self::DEFAULT_MODEL;
    }

    public static function getUnsupportedSettings(string $model): array
    {
        $unsupportedSettings = [];
        if (
            preg_match(self::PATTERN_MODEL_GENERATION, $model, $matches) === 1
            && (int)$matches[1] < self::MINIMUM_MODEL_GENERATION_WITH_THINKING_LEVEL
        ) {
            $unsupportedSettings[] = self::SETTING_THINKING_LEVEL;
        }
        return $unsupportedSettings;
    }

    public function getAvailableModels(string $apiKey): array
    {
        return $this->modelListService?->getGroupedModels($apiKey) ?? [];
    }

    public function checkApiKey(): void
    {
        if ($this->apiKey === '') {
            throw new ConfigurationException('Google API key not configured', 1764254037);
        }
    }

    public function getApiUrl(): string
    {
        return $this->apiUrl . $this->model;
    }

    public function analyzeImageForLanguages(File $file, array $languageCodes): array
    {
        $this->checkApiKey();
        $imageData = base64_encode($file->getContents());
        return $this->generateMetadataWithGemini($imageData, $file->getMimeType(), $languageCodes);
    }

    protected function generateMetadataWithGemini(string $imageData, string $mimeType, array $languageCodes): array
    {
        $payload = [
            'contents' => [
                [
                    'parts' => [
                        [
                            'text' => $this->getPrompt($languageCodes),
                        ],
                        [
                            'inline_data' => [
                                'mime_type' => $mimeType,
                                'data' => $imageData,
                            ],
                        ],
                    ],
                ],
            ],
        ];
        if (in_array(self::SETTING_THINKING_LEVEL, static::getUnsupportedSettings($this->model), true) === false) {
            $payload['generationConfig']['thinkingConfig']['thinkingLevel'] = ConfigurationUtility::getThinkingLevel();
        }
        $additionalOptions = [
            // Guzzle exceptions on 4xx/5xx truncate the response body that contains the actual API error
            'http_errors' => false,
            'headers' => [
                'x-goog-api-key' => $this->apiKey,
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode($payload),
        ];
        $response = $this->requestFactory->request($this->getApiUrl(), $this->requestMethod, $additionalOptions);
        if ($response->getStatusCode() !== 200) {
            throw new ApiException('Failed to analyze image (HTTP ' . $response->getStatusCode() . '): '
                . $this->getErrorMessage($response->getBody()->getContents()), 1764248501);
        }
        $responseData = json_decode($response->getBody()->getContents(), true);
        if (isset($responseData['candidates'][0]['content']['parts']) === false) {
            throw new ApiException('Invalid response from Gemini API: ' . json_encode($responseData), 1764248502);
        }
        $text = $responseData['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $text = $this->extractJsonFromResponse($text);
        $data = json_decode($text, true);
        if ($data === null) {
            throw new ApiException('Failed to parse JSON response: ' . $text, 1764248503);
        }
        $result = [];
        foreach ($languageCodes as $languageCode) {
            $languageData = $data[$languageCode] ?? [];
            $result[$languageCode] = [
                'title' => $languageData['title'] ?? '',
                'description' => $languageData['description'] ?? '',
                'alternativeText' => $languageData['alternativeText'] ?? '',
            ];
        }
        return $result;
    }
}
