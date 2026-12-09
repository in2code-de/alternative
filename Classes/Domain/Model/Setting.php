<?php

declare(strict_types=1);

namespace In2code\Alternative\Domain\Model;

final class Setting
{
    public const TYPE_TEXT = 'text';
    public const TYPE_TEXTAREA = 'textarea';
    public const TYPE_PASSWORD = 'password';
    public const TYPE_SELECT = 'select';
    public const TYPE_INTEGER = 'integer';
    public const TYPE_INTEGER_LIST = 'integerList';
    public const TYPE_BOOLEAN = 'boolean';
    public const TYPE_MODEL = 'model';
    public const TYPE_LABEL = 'label';

    private const PATTERN_INTEGER_LIST = '~^\d+(\s*,\s*\d+)*\s*,?$~';
    private const PATTERN_MODEL = '~^[A-Za-z0-9][A-Za-z0-9._:-]*$~';
    private const LABEL_PREFIX = 'LLL:';
    private const LABEL_PREFIX_EXTENSION = 'LLL:EXT:';

    /**
     * @param string[] $options allowed values for TYPE_SELECT
     */
    public function __construct(
        public readonly string $key,
        public readonly string $type = self::TYPE_TEXT,
        public readonly string $default = '',
        public readonly array $options = [],
        public readonly string $environmentVariable = '',
        public readonly SettingAccess $access = SettingAccess::User,
    ) {
    }

    public function isPassword(): bool
    {
        return $this->type === self::TYPE_PASSWORD;
    }

    public function isAccessibleFor(SettingAccess $access): bool
    {
        return $access->value >= $this->access->value;
    }

    public function allowsEmptyValue(): bool
    {
        return $this->default === ''
            && in_array($this->type, [self::TYPE_TEXT, self::TYPE_TEXTAREA, self::TYPE_INTEGER_LIST, self::TYPE_LABEL], true);
    }

    public function isLockedByEnvironment(): bool
    {
        return $this->getEnvironmentValue() !== '';
    }

    public function getEnvironmentValue(): string
    {
        $value = '';
        if ($this->environmentVariable !== '') {
            $value = $this->getValidValue(trim((string)getenv($this->environmentVariable)));
        }
        return $value;
    }

    public function getSource(?string $moduleValue, string $extensionConfigurationValue): SettingSource
    {
        return match (true) {
            $this->isLockedByEnvironment() => SettingSource::Environment,
            $moduleValue !== null => SettingSource::Module,
            $this->getValidValue($extensionConfigurationValue) !== '' => SettingSource::ExtensionConfiguration,
            default => SettingSource::Default,
        };
    }

    public function resolveValue(?string $moduleValue, string $extensionConfigurationValue): string
    {
        return match ($this->getSource($moduleValue, $extensionConfigurationValue)) {
            SettingSource::Environment => $this->getEnvironmentValue(),
            SettingSource::Module => (string)$moduleValue,
            default => $this->getFallbackValue($extensionConfigurationValue),
        };
    }

    /**
     * "0" is a valid value (e.g. for booleans), so only an empty or invalid value falls back to the default
     */
    public function getFallbackValue(string $extensionConfigurationValue): string
    {
        $value = $this->getValidValue($extensionConfigurationValue);
        if ($value === '') {
            $value = $this->default;
        }
        return $value;
    }

    public function isValidValue(string $value): bool
    {
        return match ($this->type) {
            self::TYPE_SELECT => $value === '' || in_array($value, $this->options, true),
            self::TYPE_INTEGER => $value === '' || (ctype_digit($value) && (int)$value > 0),
            self::TYPE_INTEGER_LIST => $value === '' || preg_match(self::PATTERN_INTEGER_LIST, $value) === 1,
            self::TYPE_BOOLEAN => in_array($value, ['', '0', '1'], true),
            self::TYPE_MODEL => $value === '' || preg_match(self::PATTERN_MODEL, $value) === 1,
            self::TYPE_LABEL => str_starts_with($value, self::LABEL_PREFIX) === false
                || str_starts_with($value, self::LABEL_PREFIX_EXTENSION),
            default => true,
        };
    }

    private function getValidValue(string $value): string
    {
        $validValue = '';
        if ($this->isValidValue($value)) {
            $validValue = $value;
        }
        return $validValue;
    }
}
