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

namespace Sonata\BlockBundle\Tests\Functional;

use Sonata\BlockBundle\Exception\Renderer\InlineDebugRenderer;
use Sonata\BlockBundle\Model\Block;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class InlineDebugRendererTest extends KernelTestCase
{
    public function testRendersExceptionDetailsInDebugMode(): void
    {
        static::bootKernel(['debug' => true]);

        $renderer = static::getContainer()->get('sonata.block.exception.renderer.inline_debug');
        static::assertInstanceOf(InlineDebugRenderer::class, $renderer);

        $block = new Block();
        $block->setId(1);

        $html = (string) $renderer->render(new \LogicException('Something <went> wrong'), $block)->getContent();

        static::assertStringContainsString('LogicException', $html);
        static::assertStringContainsString('Something &lt;went&gt; wrong', $html);
    }
}
