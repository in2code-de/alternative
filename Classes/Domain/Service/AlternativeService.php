<?php

declare(strict_types=1);

namespace In2code\Alternative\Domain\Service;

use In2code\Alternative\Domain\Repository\Llm\RepositoryInterface;
use In2code\Alternative\Exception\TranslationException;
use In2code\Alternative\Utility\ConfigurationUtility;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class AlternativeService
{
    const TABLE = 'sys_file_metadata';
    protected bool $enforce = false;

    public function __construct(
        readonly private RepositoryInterface $llmRepository,
        readonly private SiteFinder $siteFinder,
    ) {
    }

    public function setImageMetadata(File $image, bool $enforce): bool
    {
        $changed = false;
        if ($image->isMissing()) {
            return $changed;
        }
        $this->enforce = $enforce;
        $metadata = $image->getMetaData();
        $properties = $metadata->get();
        $languagesToUpdate = $this->getLanguagesToUpdate($properties, $image);
        if ($languagesToUpdate !== []) {
            $allLabels = $this->llmRepository->analyzeImageForLanguages($image, array_values($languagesToUpdate));
            foreach ($languagesToUpdate as $languageId => $languageCode) {
                $labels = $allLabels[$languageCode] ?? [];
                if ($languageId === 0) {
                    $this->updateMetadata((int)$properties['uid'], $labels);
                } else {
                    $translation = $this->findTranslation((int)$properties['uid'], $languageId)
                        ?? $this->localize((int)$properties['uid'], $languageId);
                    $this->updateMetadata((int)$translation['uid'], $labels);
                }
            }
            $changed = true;
        }
        return $changed;
    }

    protected function getLanguagesToUpdate(array $properties, File $image): array
    {
        $languagesToUpdate = [];
        foreach ($this->getAllLanguages() as $languageId => $languageCode) {
            if ($languageId === 0) {
                if ($this->shouldUpdate($properties)) {
                    $languagesToUpdate[$languageId] = $languageCode;
                }
            } else {
                $translation = $this->findTranslation((int)$properties['uid'], $languageId);
                if ($translation === null || $this->shouldUpdate($translation)) {
                    $languagesToUpdate[$languageId] = $languageCode;
                }
            }
        }
        return $languagesToUpdate;
    }

    protected function updateMetadata(int $uid, array $labels): void
    {
        $fieldsToUpdate = $this->getUpdatesFields($labels);
        if ($fieldsToUpdate !== []) {
            $connection = GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable(self::TABLE);
            $connection->update(
                self::TABLE,
                $fieldsToUpdate,
                [
                    'uid' => $uid,
                ]
            );
        }
    }

    protected function getUpdatesFields(array $labels): array
    {
        $fields = [];

        if (ConfigurationUtility::getConfigurationByKey('setTitle') === '1') {
            $fields['title'] = $labels['title'];
        }

        if (ConfigurationUtility::getConfigurationByKey('setDescription') === '1') {
            $fields['description'] = $labels['description'];
        }

        if (ConfigurationUtility::getConfigurationByKey('setAlternative') === '1') {
            $fields['alternative'] = $labels['alternativeText'];
        }

        return $fields;
    }

    protected function findTranslation(int $metadataUid, int $languageUid): ?array
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable(self::TABLE);
        $translation = $queryBuilder
            ->select('*')
            ->from(self::TABLE)
            ->where(
                $queryBuilder->expr()->eq(
                    'l10n_parent',
                    $queryBuilder->createNamedParameter($metadataUid, Connection::PARAM_INT)
                ),
                $queryBuilder->expr()->eq(
                    'sys_language_uid',
                    $queryBuilder->createNamedParameter($languageUid, Connection::PARAM_INT)
                )
            )
            ->executeQuery()
            ->fetchAssociative();
        return $translation === false ? null : $translation;
    }

    /**
     * @throws TranslationException
     */
    protected function localize(int $metadataUid, int $languageUid): array
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start([], [self::TABLE => [$metadataUid => ['localize' => $languageUid]]]);
        $dataHandler->process_cmdmap();
        if ($dataHandler->errorLog !== []) {
            throw new TranslationException(
                'Localizing ' . self::TABLE . ':' . $metadataUid . ' to language ' . $languageUid . ' failed: '
                . implode(' ', $dataHandler->errorLog),
                1798702180
            );
        }
        return $this->findTranslation($metadataUid, $languageUid) ?? throw new TranslationException(
            'No translation of ' . self::TABLE . ':' . $metadataUid . ' in language ' . $languageUid . ' found after localizing',
            1798702181
        );
    }

    /**
     *  [
     *      0 => 'en',
     *      12 => 'de',
     *      15 => 'es',
     *  ]
     *
     * @return array
     */
    protected function getAllLanguages(): array
    {
        $allowed = $this->getAllowedLanguageIds();
        $languages = [];
        foreach ($this->siteFinder->getAllSites() as $site) {
            foreach ($site->getLanguages() as $language) {
                $languageId = $language->getLanguageId();
                if (
                    array_key_exists($languageId, $languages) === false &&
                    ($allowed === [] || in_array($languageId, $allowed, true))
                ) {
                    $languages[$languageId] = $language->getLocale()->getLanguageCode();
                }
            }
        }
        return $languages;
    }

    protected function getAllowedLanguageIds(): array
    {
        $allowed = [];
        $languageString = ConfigurationUtility::getConfigurationByKey('limitToLanguages');
        if ($languageString !== '') {
            $allowed = GeneralUtility::intExplode(',', $languageString);
        }
        return $allowed;
    }

    protected function shouldUpdate(array $properties): bool
    {
        if ($this->enforce) {
            return true;
        }
        return (ConfigurationUtility::getConfigurationByKey('setTitle') !== '1' || empty($properties['title'])) &&
            (ConfigurationUtility::getConfigurationByKey('setDescription') !== '1' || empty($properties['description'])) &&
            (ConfigurationUtility::getConfigurationByKey('setAlternative') !== '1' || empty($properties['alternative']));
    }
}
