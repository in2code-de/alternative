<?php

declare(strict_types=1);

namespace In2code\Alternative\Domain\Repository\Llm;

use In2code\Alternative\Exception\ConfigurationException;
use Psr\Container\ContainerInterface;

/**
 * Class LlmRepositoryFactory
 * to allow registering own Repositories to use other language models (e.g. ChatGPT, Claude, Mistral, etc.) with
 * $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['alternative']['llmRepositoryClass'] = MyRepository::class;
 * (ensure that MyRepository implements RepositoryInterface class)
 */
class LlmRepositoryFactory
{
    private const DEFAULT_REPOSITORY_CLASS = GeminiRepository::class;

    public function __construct(
        private readonly ContainerInterface $container,
    ) {
    }

    public static function getRepositoryClass(): string
    {
        return $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['alternative']['llmRepositoryClass']
            ?? self::DEFAULT_REPOSITORY_CLASS;
    }

    public function create(): RepositoryInterface
    {
        $repositoryClass = self::getRepositoryClass();
        if (is_a($repositoryClass, RepositoryInterface::class, true) === false) {
            throw new ConfigurationException(
                sprintf(
                    'LLM repository class "%s" must implement %s',
                    $repositoryClass,
                    RepositoryInterface::class
                ),
                1735646451
            );
        }

        return $this->container->get($repositoryClass);
    }
}
