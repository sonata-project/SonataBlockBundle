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

namespace Sonata\BlockBundle\Tests\DependencyInjection\Compiler;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Sonata\BlockBundle\DependencyInjection\Compiler\TweakCompilerPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

final class TweakCompilerPassTest extends TestCase
{
    private ContainerBuilder $container;

    protected function setUp(): void
    {
        $this->container = new ContainerBuilder();

        $this->container->setDefinition('sonata.block.menu.registry', static::createStub(Definition::class));
        $this->container->setDefinition('sonata.block.loader.chain', static::createStub(Definition::class));
        $this->container->setDefinition('sonata.block.context_manager', static::createStub(Definition::class));
        $this->container->setDefinition('sonata.block.loader.service', static::createStub(Definition::class));

        $this->container->setParameter('sonata_block.blocks', []);
        $this->container->setParameter('sonata_blocks.block_types', []);
        $this->container->setParameter('sonata_block.cache_blocks', []);
        $this->container->setParameter('sonata_blocks.default_contexts', []);
        $this->container->setParameter('sonata_block.blocks_by_class', []);
    }

    public function testProcessAutowired(): void
    {
        $blockDefinition = new Definition(null, ['acme.block.service']);
        $blockDefinition->addTag('sonata.block');
        $blockDefinition->setAutoconfigured(true);

        $managerDefinition = $this->createMock(Definition::class);
        $managerDefinition->expects(static::once())->method('addMethodCall')->with('add', ['acme.block.service', 'acme.block.service', []]);

        $this->container->setDefinition('acme.block.service', $blockDefinition);
        $this->container->setDefinition('sonata.block.manager', $managerDefinition);

        $pass = new TweakCompilerPass();
        $pass->process($this->container);
    }

    public function testProcessSameBlockId(): void
    {
        $blockDefinition = new Definition(null, ['acme.block.service']);
        $blockDefinition->addTag('sonata.block');

        $managerDefinition = $this->createMock(Definition::class);
        $managerDefinition->expects(static::once())->method('addMethodCall')->with('add', ['acme.block.service', 'acme.block.service', []]);

        $this->container->setDefinition('acme.block.service', $blockDefinition);
        $this->container->setDefinition('sonata.block.manager', $managerDefinition);

        $pass = new TweakCompilerPass();
        $pass->process($this->container);
    }

    #[Group('legacy')]
    public function testProcessDifferentBlockId(): void
    {
        $blockDefinition = new Definition(null, ['acme.block.service.name']);
        $blockDefinition->addTag('sonata.block');

        $managerDefinition = $this->createMock(Definition::class);
        $managerDefinition->expects(static::once())->method('addMethodCall')->with('add', ['acme.block.service', 'acme.block.service', []]);

        $this->container->setDefinition('acme.block.service', $blockDefinition);
        $this->container->setDefinition('sonata.block.manager', $managerDefinition);

        $pass = new TweakCompilerPass();
        $pass->process($this->container);
    }

    public function testConfiguredContextsAreUsedForBlocksWithoutTagContext(): void
    {
        $this->assertBlockRegisteredWithContexts(
            ['only_for_developers'],
            [],
            ['acme.block.service' => ['contexts' => ['only_for_developers'], 'templates' => [], 'settings' => []]]
        );
    }

    public function testTagContextWinsOverConfiguredContexts(): void
    {
        // e.g. an internal block of another bundle, configured by the application only to change its settings
        $this->assertBlockRegisteredWithContexts(
            ['internal'],
            ['context' => 'internal'],
            ['acme.block.service' => ['contexts' => ['sonata_page_bundle'], 'templates' => [], 'settings' => ['foo' => 'bar']]]
        );
    }

    public function testDefaultContextsAreUsedWithoutConfiguration(): void
    {
        $this->assertBlockRegisteredWithContexts(['sonata_page_bundle'], [], []);
    }

    /**
     * @param string[]                            $expectedContexts
     * @param array<string, mixed>                $tagAttributes
     * @param array<string, array<string, mixed>> $blocksConfiguration
     */
    private function assertBlockRegisteredWithContexts(array $expectedContexts, array $tagAttributes, array $blocksConfiguration): void
    {
        $this->container->setParameter('sonata_blocks.default_contexts', ['sonata_page_bundle']);
        $this->container->setParameter('sonata_block.blocks', $blocksConfiguration);
        $this->container->setParameter('sonata_blocks.block_types', array_keys($blocksConfiguration));

        $blockDefinition = new Definition();
        $blockDefinition->addTag('sonata.block', $tagAttributes);

        $managerDefinition = $this->createMock(Definition::class);
        $managerDefinition->expects(static::once())->method('addMethodCall')
            ->with('add', ['acme.block.service', 'acme.block.service', $expectedContexts]);

        $this->container->setDefinition('acme.block.service', $blockDefinition);
        $this->container->setDefinition('sonata.block.manager', $managerDefinition);

        (new TweakCompilerPass())->process($this->container);
    }
}
