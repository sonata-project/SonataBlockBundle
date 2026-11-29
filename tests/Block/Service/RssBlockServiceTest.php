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

namespace Sonata\BlockBundle\Tests\Block\Service;

use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use Sonata\BlockBundle\Block\BlockContext;
use Sonata\BlockBundle\Block\BlockContextInterface;
use Sonata\BlockBundle\Block\Service\RssBlockService;
use Sonata\BlockBundle\Form\Mapper\FormMapper;
use Sonata\BlockBundle\Model\Block;
use Sonata\BlockBundle\Model\BlockInterface;
use Sonata\BlockBundle\Test\BlockServiceTestCase;
use Sonata\BlockBundle\Tests\Fixtures\Stream\FakeHttpStreamWrapper;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\OptionsResolver\OptionsResolver;

#[AllowMockObjectsWithoutExpectations]
final class RssBlockServiceTest extends BlockServiceTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // no real network request in tests, the fake server does not return a valid feed
        FakeHttpStreamWrapper::register('<html><body>Not a feed</body></html>');
    }

    protected function tearDown(): void
    {
        FakeHttpStreamWrapper::restore();

        parent::tearDown();
    }

    /**
     * only test if the API is not broken.
     */
    public function testService(): void
    {
        $service = new RssBlockService($this->twig);

        $block = new Block();
        $block->setType('core.text');
        $block->setSettings([
            'content' => 'my text',
        ]);

        $optionResolver = new OptionsResolver();
        $service->configureSettings($optionResolver);

        $blockContext = new BlockContext($block, $optionResolver->resolve());

        $formMapper = $this->createMock(FormMapper::class);
        $formMapper->expects(static::exactly(2))->method('add');

        $service->configureCreateForm($formMapper, $block);
        $service->configureEditForm($formMapper, $block);

        $service->execute($blockContext);
    }

    public function testExecute(): void
    {
        $block = static::createStub(BlockInterface::class);

        $blockContext = static::createStub(BlockContextInterface::class);
        $blockContext->method('getTemplate')
            ->willReturn('@SonataBlock/Block/block_core_rss.html.twig');
        $blockContext->method('getSettings')
            ->willReturn([
                'title' => 'foo',
                'url' => 'http://example.com',
            ]);
        $blockContext->method('getBlock')
            ->willReturn($block);

        $this->twig->expects(static::once())->method('render')
            ->with('@SonataBlock/Block/block_core_rss.html.twig', [
                'feeds' => false,
                'block' => $block,
                'settings' => [
                    'title' => 'foo',
                    'url' => 'http://example.com',
                ],
            ]);

        $service = new RssBlockService($this->twig);
        $response = $service->execute($blockContext);

        static::assertInstanceOf(Response::class, $response);
    }
}
