<?php

declare(strict_types=1);

namespace In2code\Alternative\Domain\Model;

enum SettingSource: string
{
    case Environment = 'environment';
    case Module = 'module';
    case ExtensionConfiguration = 'extensionConfiguration';
    case Default = 'none';
}
