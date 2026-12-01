<?php

namespace Leapfu\CloudPrinter\Tests\Unit\Support;

use Leapfu\CloudPrinter\Support\ReceiptBuilder;
use PHPUnit\Framework\TestCase;

class ReceiptBuilderTest extends TestCase
{
    public function testFeieDialectBuild()
    {
        $content = ReceiptBuilder::make('feie')
            ->title('店铺')
            ->text('订单 #1')
            ->line('-', 8)
            ->qr('https://example.com')
            ->cut()
            ->build();

        $this->assertStringContainsString('<CB>店铺</CB><BR>', $content);
        $this->assertStringContainsString('订单 #1<BR>', $content);
        $this->assertStringContainsString('--------<BR>', $content);
        $this->assertStringContainsString('<QR>https://example.com</QR>', $content);
        $this->assertStringContainsString('<CUT>', $content);
        // 默认 3 个空行插在切刀前
        $this->assertStringContainsString('<BR><BR><BR><CUT>', $content);
    }

    public function testPlainDialect()
    {
        $content = ReceiptBuilder::make('plain')
            ->title('T')
            ->text('line')
            ->build();

        $this->assertSame("T\nline\n\n\n\n", $content);
    }

    public function testTrailingFeedCanBeDisabled()
    {
        $content = ReceiptBuilder::make('plain')
            ->trailingFeed(0)
            ->title('T')
            ->text('line')
            ->build();

        $this->assertSame("T\nline\n", $content);
    }

    public function testItemsAndKeyValue()
    {
        $content = ReceiptBuilder::make('plain')
            ->items([
                ['name' => '拿铁', 'qty' => 1, 'price' => '18'],
            ], 16)
            ->keyValue('合计', '18', 16)
            ->build();

        $this->assertStringContainsString('拿铁', $content);
        $this->assertStringContainsString('18', $content);
        $this->assertStringContainsString('合计', $content);
    }
}
