<?php
// +----------------------------------------------------------------------
// | 蓝斧LEAPFU [ 探索不止，步履不停 ]
// +----------------------------------------------------------------------
// | Copyright (c) 2024 https://www.leapfu.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed Cloud Printer SDK is open source under the MIT license
// +----------------------------------------------------------------------
// | Author: Leapfu  <leapfu@hotmail.com>
// +----------------------------------------------------------------------

namespace Leapfu\CloudPrinter\Support;

/**
 * 小票内容链式排版助手
 *
 * 默认方言 feie（标签与芯烨基本通用），也可切到 xpyun / plain。
 */
class ReceiptBuilder
{
    protected string $dialect = 'feie';

    /** @var list<string> */
    protected array $lines = [];

    /**
     * build() 时在文末自动补的空行数（切刀前也会插入，方便热敏纸走纸）
     */
    protected int $trailingFeed = 3;

    public static function make(string $dialect = 'feie'): self
    {
        return (new self())->dialect($dialect);
    }

    public function dialect(string $dialect): self
    {
        $this->dialect = strtolower($dialect);

        return $this;
    }

    /**
     * 设置文末自动空行数，传 0 可关闭
     */
    public function trailingFeed(int $lines): self
    {
        $this->trailingFeed = max(0, $lines);

        return $this;
    }

    public function title(string $text): self
    {
        return $this->append($this->wrapTitle($text));
    }

    public function text(string $text): self
    {
        return $this->append($text . $this->br());
    }

    public function bold(string $text): self
    {
        return $this->append($this->wrapBold($text) . $this->br());
    }

    public function center(string $text): self
    {
        return $this->append($this->wrapCenter($text) . $this->br());
    }

    public function line(string $char = '-', int $width = 32): self
    {
        $char = mb_substr($char, 0, 1);
        if ($char === '') {
            $char = '-';
        }

        return $this->text(str_repeat($char, max(1, $width)));
    }

    /**
     * 键值行，如：合计 ...... 28.00
     */
    public function keyValue(string $key, string $value, int $width = 32): self
    {
        $keyLen = mb_strlen($key);
        $valueLen = mb_strlen($value);
        $space = $width - $keyLen - $valueLen;
        if ($space < 1) {
            $space = 1;
        }

        return $this->text($key . str_repeat(' ', $space) . $value);
    }

    /**
     * 商品明细：[['name'=>'咖啡','qty'=>1,'price'=>'18.00'], ...]
     *
     * @param list<array{name?:string,qty?:int|string,price?:string}> $items
     */
    public function items(array $items, int $width = 32): self
    {
        foreach ($items as $item) {
            $name = (string) ($item['name'] ?? '');
            $qty = (string) ($item['qty'] ?? '');
            $price = (string) ($item['price'] ?? '');
            $right = trim($qty . '  ' . $price);
            $this->keyValue($name, $right, $width);
        }

        return $this;
    }

    public function qr(string $content): self
    {
        return $this->append($this->wrapQr($content) . $this->br());
    }

    /**
     * 手动追加空行（走纸）
     */
    public function feed(int $lines = 3): self
    {
        for ($i = 0; $i < max(0, $lines); $i++) {
            $this->append($this->br());
        }

        return $this;
    }

    public function cut(): self
    {
        if ($this->dialect === 'plain') {
            return $this;
        }

        return $this->append('<CUT>');
    }

    public function raw(string $content): self
    {
        return $this->append($content);
    }

    public function build(): string
    {
        $content = implode('', $this->lines);
        if ($this->trailingFeed <= 0) {
            return $content;
        }

        $blank = str_repeat($this->br(), $this->trailingFeed);

        // 有切刀指令时，空行插在 <CUT> 之前，避免最后几行贴在刀口
        if (str_ends_with($content, '<CUT>')) {
            return substr($content, 0, -strlen('<CUT>')) . $blank . '<CUT>';
        }

        return $content . $blank;
    }

    public function __toString(): string
    {
        return $this->build();
    }

    protected function append(string $chunk): self
    {
        $this->lines[] = $chunk;

        return $this;
    }

    protected function br(): string
    {
        return $this->dialect === 'plain' ? "\n" : '<BR>';
    }

    protected function wrapTitle(string $text): string
    {
        return match ($this->dialect) {
            'plain' => $text . "\n",
            'xpyun' => '<CB>' . $text . '</CB>' . $this->br(),
            default => '<CB>' . $text . '</CB>' . $this->br(),
        };
    }

    protected function wrapBold(string $text): string
    {
        return match ($this->dialect) {
            'plain' => $text,
            default => '<BOLD>' . $text . '</BOLD>',
        };
    }

    protected function wrapCenter(string $text): string
    {
        return match ($this->dialect) {
            'plain' => $text,
            default => '<C>' . $text . '</C>',
        };
    }

    protected function wrapQr(string $content): string
    {
        return match ($this->dialect) {
            'plain' => '[QR]' . $content,
            default => '<QR>' . $content . '</QR>',
        };
    }
}
