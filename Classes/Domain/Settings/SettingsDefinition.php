<?php

declare(strict_types=1);

namespace In2code\Alternative\Domain\Settings;

use In2code\Alternative\Domain\Model\Setting;
use In2code\Alternative\Domain\Model\SettingAccess;
use In2code\Alternative\Utility\ConfigurationUtility;

class SettingsDefinition
{
    /**
     * @var array<string, Setting>
     */
    private array $settings = [];

    public function getSettingByKey(string $key): Setting
    {
        return $this->getSettings()[$key] ?? new Setting($key);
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
     * @return array<string, Setting>
     */
    public function getSettings(): array
    {
        if ($this->settings === []) {
            $this->settings = $this->buildSettings();
        }
        return $this->settings;
    }

    /**
     * @return array<string, Setting>
     */
    protected function buildSettings(): array
    {
        return [
            'apiKey' => new Setting(
                key: 'apiKey',
                type: Setting::TYPE_PASSWORD,
                environmentVariable: ConfigurationUtility::ENVIRONMENT_API_KEY,
                access: SettingAccess::Admin,
            ),
            'geminiModel' => new Setting(
                key: 'geminiModel',
                type: Setting::TYPE_MODEL,
                default: ConfigurationUtility::DEFAULT_GEMINI_MODEL,
                environmentVariable: ConfigurationUtility::ENVIRONMENT_GEMINI_MODEL,
            ),
            'thinkingLevel' => new Setting(
                key: 'thinkingLevel',
                type: Setting::TYPE_SELECT,
                default: ConfigurationUtility::DEFAULT_THINKING_LEVEL,
                options: ConfigurationUtility::THINKING_LEVELS,
                environmentVariable: ConfigurationUtility::ENVIRONMENT_THINKING_LEVEL,
            ),
            'promptPrefix' => new Setting(
                key: 'promptPrefix',
                type: Setting::TYPE_TEXTAREA,
                environmentVariable: ConfigurationUtility::ENVIRONMENT_PROMPT_PREFIX,
            ),
            'promptPrefixFile' => new Setting(
                key: 'promptPrefixFile',
                access: SettingAccess::SystemMaintainer,
            ),
            'setAlternative' => new Setting(
                key: 'setAlternative',
                type: Setting::TYPE_BOOLEAN,
                default: '1',
            ),
            'setTitle' => new Setting(
                key: 'setTitle',
                type: Setting::TYPE_BOOLEAN,
                default: '1',
            ),
            'setDescription' => new Setting(
                key: 'setDescription',
                type: Setting::TYPE_BOOLEAN,
                default: '1',
            ),
            'showButtonInFileList' => new Setting(
                key: 'showButtonInFileList',
                type: Setting::TYPE_BOOLEAN,
                default: '1',
            ),
            'limitToLanguages' => new Setting(
                key: 'limitToLanguages',
                type: Setting::TYPE_INTEGER_LIST,
            ),
            'maxLengthTitle' => new Setting(
                key: 'maxLengthTitle',
                type: Setting::TYPE_INTEGER,
                default: '50',
            ),
            'maxLengthAlternative' => new Setting(
                key: 'maxLengthAlternative',
                type: Setting::TYPE_INTEGER,
                default: '125',
            ),
            'maxLengthDescription' => new Setting(
                key: 'maxLengthDescription',
                type: Setting::TYPE_INTEGER,
                default: '255',
            ),
        ];
    }
}
