<?php

use In2code\Alternative\Controller\ModuleController;
use In2code\Alternative\Controller\SettingsModuleController;
use TYPO3\CMS\Backend\Security\SudoMode\Access\AccessLifetime;
use TYPO3\CMS\Core\Information\Typo3Version;

/**
 * The module "in2code_ai" is defined identically in all in2code AI extensions (alternative, imager, sitescore, texter),
 * so each extension can be installed standalone while all of them share one "AI" module in the backend:
 * - TYPO3 13: main module "AI" in the module menu, one entry per extension below
 * - TYPO3 14: module "Admin Tools > AI" with a card based overview of the extensions (showSubmoduleOverview)
 * Keep this definition in sync with the other extensions.
 */
$isTypo3Version14 = (new Typo3Version())->getMajorVersion() >= 14;
$languageFile = 'LLL:EXT:alternative/Resources/Private/Language/Backend/locallang_module.xlf:';

return [
    'in2code_ai' => $isTypo3Version14
        ? [
            'parent' => 'admin',
            'access' => 'user',
            'path' => '/module/in2code-ai',
            'icon' => 'EXT:alternative/Resources/Public/Icons/ModuleAiV14.svg',
            'labels' => [
                'title' => $languageFile . 'mainmodule.title',
            ],
            'appearance' => [
                'dependsOnSubmodules' => true,
            ],
            'showSubmoduleOverview' => true,
        ]
        : [
            'labels' => [
                'title' => $languageFile . 'mainmodule.title',
            ],
            'icon' => 'EXT:alternative/Resources/Public/Icons/ModuleGroupAiV13.svg',
            'position' => ['after' => 'file'],
        ],
    'in2code_ai_alternative' => [
        'parent' => 'in2code_ai',
        'access' => 'user',
        'path' => '/module/in2code-ai/alternative',
        'icon' => 'EXT:alternative/Resources/Public/Icons/' . ($isTypo3Version14 ? 'ModuleV14.svg' : 'ModuleV13.svg'),
        'labels' => [
            'title' => $languageFile . 'module.title',
            'description' => $languageFile . 'module.description',
            'shortDescription' => $languageFile . 'module.shortDescription',
        ],
        'routes' => [
            '_default' => [
                'target' => SettingsModuleController::class . '::indexAction',
            ],
            'save' => [
                'target' => SettingsModuleController::class . '::saveAction',
                'methods' => ['POST'],
                'sudoMode' => [
                    'group' => 'in2code_ai',
                    'lifetime' => AccessLifetime::medium,
                ],
            ],
        ],
    ],
    'alternative_Module' => [
        'parent' => 'file',
        'position' => ['bottom'],
        'access' => 'user',
        'iconIdentifier' => 'EXT:alternative/Resources/Public/Icons/Extension.svg',
        'path' => '/module/alternative/module',
        'labels' => 'LLL:EXT:alternative/Resources/Private/Language/Backend/locallang.xlf:button.translate',
        'extensionName' => 'Alternative',
        'controllerActions' => [
            ModuleController::class => [
                'addMetadata',
                'addMetadataFromFolder',
            ],
        ],
    ],
];
