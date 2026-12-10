<?php

declare(strict_types=1);

namespace In2code\Alternative\Domain\Service;

use In2code\Alternative\Domain\Model\Setting;
use In2code\Alternative\Domain\Model\SettingAccess;
use In2code\Alternative\Domain\Repository\Llm\LlmRepositoryFactory;
use In2code\Alternative\Domain\Repository\Llm\ModelListProviderInterface;
use In2code\Alternative\Domain\Repository\SettingsRepository;
use In2code\Alternative\Domain\Settings\SettingsDefinition;
use In2code\Alternative\Utility\ConfigurationUtility;

class SettingsService
{
    private const FORM_SETTINGS = 'settings';
    private const FORM_REMOVE_SECRETS = 'removeSecrets';
    private const FORM_EMPTY_OVERRIDES = 'emptyOverrides';
    private const MASK = '••••••••';
    private const VISIBLE_SECRET_CHARACTERS = 4;
    private const MINIMUM_SECRET_LENGTH_FOR_HINT = 12;
    private const MODEL_LIST_HINT_NO_API_KEY = 'noApiKey';
    private const MODEL_LIST_HINT_NOT_LOADED = 'notLoaded';

    public function __construct(
        private readonly SettingsDefinition $settingsDefinition,
        private readonly SettingsRepository $settingsRepository,
        private readonly LlmRepositoryFactory $llmRepositoryFactory,
    ) {
    }

    /**
     * Secrets are never passed to the view, only a masked hint and where the value comes from
     */
    public function getSettingsForView(SettingAccess $access): array
    {
        $moduleSettings = $this->settingsRepository->findAll();
        $keysUnsupportedByModel = $this->settingsDefinition->getKeysUnsupportedByModel();
        $rows = [];
        foreach ($this->getAccessibleSettings($access) as $setting) {
            $moduleValue = isset($moduleSettings[$setting->key]) ? (string)$moduleSettings[$setting->key] : null;
            $extensionConfigurationValue = ConfigurationUtility::getExtensionConfigurationByKey($setting->key);
            $isPassword = $setting->isPassword();
            $isEmptyOverride = $moduleValue === '';
            $modelGroups = $this->getModelGroups($setting);
            $rows[] = [
                'key' => $setting->key,
                'type' => $setting->type,
                'options' => $setting->options,
                'modelGroups' => $modelGroups,
                'valueInModelGroups' => $this->isInGroups((string)$moduleValue, $modelGroups),
                'modelListHint' => $this->getModelListHint($setting, $modelGroups),
                'environmentVariable' => $setting->environmentVariable,
                'lockedByEnvironment' => $setting->isLockedByEnvironment(),
                'unsupportedByModel' => in_array($setting->key, $keysUnsupportedByModel, true),
                'value' => $isPassword ? '' : (string)$moduleValue,
                'fallback' => $isPassword || $isEmptyOverride
                    ? ''
                    : $setting->getFallbackValue($extensionConfigurationValue),
                'emptyOverridable' => $this->isEmptyOverridable($setting, $extensionConfigurationValue),
                'emptyOverride' => $isEmptyOverride,
                'source' => $setting->getSource($moduleValue, $extensionConfigurationValue)->value,
                'maskedValue' => $isPassword
                    ? $this->getMaskedValue($setting->resolveValue($moduleValue, $extensionConfigurationValue))
                    : '',
            ];
        }
        return $rows;
    }

    /**
     * @return string[] keys of settings with invalid values that were not saved
     */
    public function save(array $formData, SettingAccess $access): array
    {
        $input = (array)($formData[self::FORM_SETTINGS] ?? []);
        $removeSecrets = (array)($formData[self::FORM_REMOVE_SECRETS] ?? []);
        $emptyOverrides = (array)($formData[self::FORM_EMPTY_OVERRIDES] ?? []);
        $moduleSettings = $this->settingsRepository->findAll();
        $invalidKeys = [];
        $submittedSettings = array_filter(
            $this->getEditableSettings($access),
            static fn(Setting $setting): bool => array_key_exists($setting->key, $input)
        );
        foreach ($submittedSettings as $setting) {
            $value = is_string($input[$setting->key]) ? trim($input[$setting->key]) : null;
            if ($value === null || $setting->isValidValue($value) === false) {
                $invalidKeys[] = $setting->key;
            } elseif ($setting->isPassword()) {
                $moduleSettings = $this->applySecret($moduleSettings, $setting, $value, isset($removeSecrets[$setting->key]));
            } else {
                $moduleSettings = $this->applyValue($moduleSettings, $setting, $value, isset($emptyOverrides[$setting->key]));
            }
        }
        $this->settingsRepository->persist($moduleSettings);
        return $invalidKeys;
    }

    /**
     * @return Setting[]
     */
    protected function getAccessibleSettings(SettingAccess $access): array
    {
        return array_filter(
            $this->settingsDefinition->getSettings(),
            static fn(Setting $setting): bool => $setting->isAccessibleFor($access)
        );
    }

    /**
     * @return Setting[]
     */
    protected function getEditableSettings(SettingAccess $access): array
    {
        return array_filter(
            $this->getAccessibleSettings($access),
            static fn(Setting $setting): bool => $setting->isLockedByEnvironment() === false
        );
    }

    /**
     * An empty secret field keeps the stored secret, so it never has to be sent to the browser
     */
    protected function applySecret(array $moduleSettings, Setting $setting, string $value, bool $remove): array
    {
        if ($value !== '') {
            $moduleSettings[$setting->key] = $value;
        } elseif ($remove) {
            unset($moduleSettings[$setting->key]);
        }
        return $moduleSettings;
    }

    /**
     * An explicitly stored empty value overrules a value from the extension configuration
     */
    protected function applyValue(array $moduleSettings, Setting $setting, string $value, bool $overrideWithEmpty): array
    {
        $extensionConfigurationValue = ConfigurationUtility::getExtensionConfigurationByKey($setting->key);
        if ($value !== '' || ($overrideWithEmpty && $this->isEmptyOverridable($setting, $extensionConfigurationValue))) {
            $moduleSettings[$setting->key] = $value;
        } else {
            unset($moduleSettings[$setting->key]);
        }
        return $moduleSettings;
    }

    protected function isEmptyOverridable(Setting $setting, string $extensionConfigurationValue): bool
    {
        return $setting->allowsEmptyValue() && $extensionConfigurationValue !== '';
    }

    /**
     * @return array<string, array<string, string>>
     */
    protected function getModelGroups(Setting $setting): array
    {
        $modelGroups = [];
        $apiKey = $this->isModelListAvailable($setting) ? ConfigurationUtility::getApiKey() : '';
        if ($apiKey !== '') {
            try {
                $repository = $this->llmRepositoryFactory->create();
                if ($repository instanceof ModelListProviderInterface) {
                    $modelGroups = $repository->getAvailableModels($apiKey);
                }
            } catch (\Throwable) {
                // An unavailable model list falls back to the text field
            }
        }
        return $modelGroups;
    }

    protected function isModelListAvailable(Setting $setting): bool
    {
        return $setting->type === Setting::TYPE_MODEL
            && $setting->isLockedByEnvironment() === false
            && is_a(LlmRepositoryFactory::getRepositoryClass(), ModelListProviderInterface::class, true);
    }

    protected function getModelListHint(Setting $setting, array $modelGroups): string
    {
        $hint = '';
        if ($this->isModelListAvailable($setting) && $modelGroups === []) {
            $hint = ConfigurationUtility::getApiKey() === ''
                ? self::MODEL_LIST_HINT_NO_API_KEY
                : self::MODEL_LIST_HINT_NOT_LOADED;
        }
        return $hint;
    }

    /**
     * @param array<string, array<string, string>> $groups
     */
    protected function isInGroups(string $value, array $groups): bool
    {
        return array_key_exists($value, array_replace([], ...array_values($groups)));
    }

    protected function getMaskedValue(string $value): string
    {
        $masked = '';
        if (strlen($value) >= self::MINIMUM_SECRET_LENGTH_FOR_HINT) {
            $masked = self::MASK . substr($value, -self::VISIBLE_SECRET_CHARACTERS);
        } elseif ($value !== '') {
            $masked = self::MASK;
        }
        return $masked;
    }
}
