<?php

use In2code\Alternative\Controller\ModuleController;

return [
    'alternative_Module' => [
        // Not below "file" (TYPO3 14 then nests the file list); "web" exists in v13 and is an alias of "content" in v14
        'parent' => 'web',
        'position' => ['bottom'],
        'access' => 'user',
        'iconIdentifier' => 'EXT:alternative/Resources/Public/Icons/Extension.svg',
        'path' => '/module/alternative/module',
        'labels' => 'LLL:EXT:alternative/Resources/Private/Language/Backend/locallang.xlf:button.translate',
        'extensionName' => 'Alternative',
        'inheritNavigationComponentFromMainModule' => false,
        'appearance' => [
            'renderInModuleMenu' => false,
        ],
        'controllerActions' => [
            ModuleController::class => [
                'addMetadata',
                'addMetadataFromFolder',
            ],
        ],
    ],
];
