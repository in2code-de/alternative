<?php

declare(strict_types=1);

namespace In2code\Alternative\Utility;

use In2code\Alternative\Domain\Repository\SettingsRepository;
use In2code\Alternative\Domain\Settings\SettingsDefinition;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class ConfigurationUtility
{
    public const DEFAULT_GEMINI_MODEL = 'gemini-3.5-flash-lite:generateContent';
    public const DEFAULT_THINKING_LEVEL = 'minimal';
    public const THINKING_LEVELS = ['minimal', 'low', 'medium', 'high'];
    public const ENVIRONMENT_API_KEY = 'GOOGLE_API_KEY';
    public const ENVIRONMENT_GEMINI_MODEL = 'GOOGLE_GEMINI_MODEL';
    public const GENERATES_IMAGES = false;
    public const ENVIRONMENT_THINKING_LEVEL = 'ALTERNATIVE_GEMINI_THINKING_LEVEL';
    public const ENVIRONMENT_PROMPT_PREFIX = 'ALTERNATIVE_PROMPT_PREFIX';

    private const PATTERN_MODEL_GENERATION = '~^gemini-(\d+)~';
    private const MINIMUM_MODEL_GENERATION_WITH_THINKING_LEVEL = 3;

    private static ?SettingsDefinition $settingsDefinition = null;

    public static function getConfigurationByKey(string $key): string
    {
        return self::getSettingsDefinition()
            ->getSettingByKey($key)
            ->resolveValue(self::getModuleSettingByKey($key), self::getExtensionConfigurationByKey($key));
    }

    public static function isEnabled(string $key): bool
    {
        return self::getConfigurationByKey($key) === '1';
    }

    public static function getExtensionConfigurationByKey(string $key): string
    {
        $configuration = GeneralUtility::makeInstance(ExtensionConfiguration::class)->get('alternative');
        return trim((string)($configuration[$key] ?? ''));
    }

    public static function getApiKey(): string
    {
        return self::getConfigurationByKey('apiKey');
    }

    public static function getModel(): string
    {
        return self::getConfigurationByKey('geminiModel');
    }

    public static function getThinkingLevel(): string
    {
        return self::getConfigurationByKey('thinkingLevel');
    }

    public static function isThinkingLevelSupported(): bool
    {
        $isSupported = true;
        if (preg_match(self::PATTERN_MODEL_GENERATION, self::getModel(), $matches) === 1) {
            $isSupported = (int)$matches[1] >= self::MINIMUM_MODEL_GENERATION_WITH_THINKING_LEVEL;
        }
        return $isSupported;
    }

    protected static function getSettingsDefinition(): SettingsDefinition
    {
        self::$settingsDefinition ??= GeneralUtility::makeInstance(SettingsDefinition::class);
        return self::$settingsDefinition;
    }

    /**
     * Database may not be available (e.g. install tool), fall back to the extension configuration then
     */
    protected static function getModuleSettingByKey(string $key): ?string
    {
        try {
            $value = GeneralUtility::makeInstance(SettingsRepository::class)->findByKey($key);
        } catch (\Throwable) {
            $value = null;
        }
        return $value;
    }
}
