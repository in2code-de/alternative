<?php

declare(strict_types=1);

namespace In2code\Alternative\Domain\Settings;

use In2code\Alternative\Domain\Model\Setting;
use In2code\Alternative\Domain\Model\SettingAccess;
use In2code\Alternative\Utility\ConfigurationUtility;

class SettingsDefinition
{
    public function getSettingByKey(string $key): Setting
    {
        $settings = array_filter(
            $this->getSettings(),
            static fn(Setting $setting): bool => $setting->key === $key
        );
        return reset($settings) ?: new Setting($key);
    }

    /**
     * @return string[]
     */
    public function getKeysUnsupportedByModel(): array
    {
        $keys = [];
        if (ConfigurationUtility::isThinkingLevelSupported() === false) {
            $keys[] = 'thinkingLevel';
        }
        return $keys;
    }

    /**
     * @return Setting[]
     */
    public function getSettings(): array
    {
        return [
            new Setting(
                key: 'apiKey',
                type: Setting::TYPE_PASSWORD,
                environmentVariable: ConfigurationUtility::ENVIRONMENT_API_KEY,
                access: SettingAccess::Admin,
            ),
            new Setting(
                key: 'geminiModel',
                type: Setting::TYPE_MODEL,
                default: ConfigurationUtility::DEFAULT_GEMINI_MODEL,
                environmentVariable: ConfigurationUtility::ENVIRONMENT_GEMINI_MODEL,
            ),
            new Setting(
                key: 'thinkingLevel',
                type: Setting::TYPE_SELECT,
                default: ConfigurationUtility::DEFAULT_THINKING_LEVEL,
                options: ConfigurationUtility::THINKING_LEVELS,
                environmentVariable: ConfigurationUtility::ENVIRONMENT_THINKING_LEVEL,
            ),
            new Setting(
                key: 'promptPrefix',
                type: Setting::TYPE_TEXTAREA,
                environmentVariable: ConfigurationUtility::ENVIRONMENT_PROMPT_PREFIX,
            ),
            new Setting(
                key: 'promptPrefixFile',
                access: SettingAccess::SystemMaintainer,
            ),
            new Setting(
                key: 'setAlternative',
                type: Setting::TYPE_BOOLEAN,
                default: '1',
            ),
            new Setting(
                key: 'setTitle',
                type: Setting::TYPE_BOOLEAN,
                default: '1',
            ),
            new Setting(
                key: 'setDescription',
                type: Setting::TYPE_BOOLEAN,
                default: '1',
            ),
            new Setting(
                key: 'showButtonInFileList',
                type: Setting::TYPE_BOOLEAN,
                default: '1',
            ),
            new Setting(
                key: 'limitToLanguages',
                type: Setting::TYPE_INTEGER_LIST,
            ),
            new Setting(
                key: 'maxLengthTitle',
                type: Setting::TYPE_INTEGER,
                default: '50',
            ),
            new Setting(
                key: 'maxLengthAlternative',
                type: Setting::TYPE_INTEGER,
                default: '125',
            ),
            new Setting(
                key: 'maxLengthDescription',
                type: Setting::TYPE_INTEGER,
                default: '255',
            ),
        ];
    }
}
