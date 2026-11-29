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

namespace Sonata\BlockBundle\Tests\DependencyInjection;

use Matthias\SymfonyDependencyInjectionTest\PhpUnit\AbstractExtensionTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Sonata\BlockBundle\DependencyInjection\SonataBlockExtension;

final class SonataBlockExtensionTest extends AbstractExtensionTestCase
{
    public function testLoadDefault(): void
    {
        $this->setParameter('kernel.bundles', []);
        $this->load();

        $this->assertContainerBuilderHasService('sonata.block.service.container');
        $this->assertContainerBuilderHasService('sonata.block.service.empty');
        $this->assertContainerBuilderHasService('sonata.block.service.text');
        $this->assertContainerBuilderHasService('sonata.block.service.rss');
        $this->assertContainerBuilderHasService('sonata.block.service.template');

        $this->assertContainerBuilderNotHasService('sonata.block.service.menu');
    }

    public function testLoadWithKnpMenuBundle(): void
    {
        $this->setParameter('kernel.bundles', ['KnpMenuBundle' => true]);
        $this->load();

        $this->assertContainerBuilderHasService('sonata.block.service.menu');
    }

    /**
     * @return iterable<string, array{bool, array<string, mixed>, bool}>
     */
    public static function provideProfilerCases(): iterable
    {
        yield 'default without debug' => [false, [], false];
        yield 'default with debug' => [true, [], true];
        yield 'explicitly disabled with debug' => [true, ['profiler' => ['enabled' => false]], false];
        yield 'explicitly enabled without debug' => [false, ['profiler' => ['enabled' => true]], true];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('provideProfilerCases')]
    public function testProfiler(bool $debug, array $config, bool $expectDataCollector): void
    {
        $this->setParameter('kernel.bundles', []);
        $this->setParameter('kernel.debug', $debug);
        $this->load($config);

        static::assertSame($expectDataCollector, $this->container->hasDefinition('sonata.block.data_collector'));
    }

    protected function getContainerExtensions(): array
    {
        return [
            new SonataBlockExtension(),
        ];
    }
}
