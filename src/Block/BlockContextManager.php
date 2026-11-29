<?php

declare(strict_types=1);

/*
 * This file is part of the Sonata Project package.
 *
 * (c) Thomas Rabaix <thomas.rabaix@sonata-project.org>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Sonata\BlockBundle\Block;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Sonata\BlockBundle\Model\BlockInterface;
use Symfony\Component\OptionsResolver\Exception\ExceptionInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class BlockContextManager implements BlockContextManagerInterface
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $settingsByType = [];

    /**
     * @var array<string, array<string, mixed>>
     *
     * @phpstan-var array<class-string, array<string, mixed>>
     */
    private array $settingsByClass = [];

    public function __construct(
        private BlockLoaderInterface $blockLoader,
        private BlockServiceManagerInterface $blockService,
        private LoggerInterface $logger = new NullLogger(),
    ) {
    }

    public function addSettingsByType(string $type, array $settings, bool $replace = false): void
    {
        $typeSettings = $this->settingsByType[$type] ?? [];
        if ($replace) {
            $this->settingsByType[$type] = array_merge($typeSettings, $settings);
        } else {
            $this->settingsByType[$type] = array_merge($settings, $typeSettings);
        }
    }

    public function addSettingsByClass(string $class, array $settings, bool $replace = false): void
    {
        $classSettings = $this->settingsByClass[$class] ?? [];
        if ($replace) {
            $this->settingsByClass[$class] = array_merge($classSettings, $settings);
        } else {
            $this->settingsByClass[$class] = array_merge($settings, $classSettings);
        }
    }

    public function exists(string $type): bool
    {
        return $this->blockLoader->exists($type);
    }

    public function get($meta, array $settings = []): BlockContextInterface
    {
        if (!$meta instanceof BlockInterface) {
            $block = $this->blockLoader->load($meta);

            if (\is_array($meta) && isset($meta['settings'])) {
                // merge user settings
                $settings = array_merge($meta['settings'], $settings);
            }

            $block->setSettings($settings);
        } else {
            $block = $meta;
        }

        try {
            $settings = $this->resolve($block, array_merge($block->getSettings(), $settings));
        } catch (ExceptionInterface $e) {
            $this->logger->error(\sprintf(
                '[cms::blockContext] block.id=%s - error while resolving options - %s',
                $block->getId() ?? '',
                $e->getMessage()
            ));

            $template = $block->getSetting('template');

            $settings = $this->resolve(
                $block,
                $settings + (\is_string($template) ? ['template' => $template] : [])
            );
        }

        return new BlockContext($block, $settings);
    }

    private function configureSettings(OptionsResolver $optionsResolver): void
    {
        // defaults for all blocks
        $optionsResolver->setDefaults([
            'attr' => [],
        ]);

        $optionsResolver->setDefined('template');

        $optionsResolver
            ->addAllowedTypes('attr', 'array')
            ->addAllowedTypes('template', 'string');
    }

    /**
     * Adds the settings configured by type and class ("sonata_block.blocks" and "sonata_block.blocks_by_class").
     *
     * This must happen after the block service configured its settings, otherwise the defaults
     * of the block service would override the configured settings.
     */
    private function configureSettingsFromConfiguration(OptionsResolver $optionsResolver, BlockInterface $block): void
    {
        $class = $block::class;
        // Legacy Doctrine proxies prepend a namespace ending in "\\__CG__\\" to the original class name.
        $proxyMarker = strrpos($class, '\\__CG__\\');
        if (false !== $proxyMarker) {
            $class = substr($class, $proxyMarker + \strlen('\\__CG__\\'));
        }
        $settingsByType = $this->settingsByType[$block->getType() ?? ''] ?? [];
        $settingsByClass = $this->settingsByClass[$class] ?? [];
        $optionsResolver->setDefaults(array_merge($settingsByType, $settingsByClass));
    }

    /**
     * @param array<string, mixed> $settings
     *
     * @return array<string, mixed>
     */
    private function resolve(BlockInterface $block, array $settings): array
    {
        $optionsResolver = new OptionsResolver();

        $this->configureSettings($optionsResolver);

        $service = $this->blockService->get($block);
        $service->configureSettings($optionsResolver);

        $this->configureSettingsFromConfiguration($optionsResolver, $block);

        return $optionsResolver->resolve($settings);
    }
}
