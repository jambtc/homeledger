<?php

declare(strict_types=1);

namespace tests\unit\components;

use app\widgets\LinkPager;
use Codeception\Test\Unit;
use yii\data\Pagination;
use yii\web\UrlManager;

class LinkPagerTest extends Unit
{
    public function testShowsThreeNumbersAndKeepsSearchParameters(): void
    {
        $html = $this->render(4);
        $xpath = $this->parse($html);
        $numbers = $xpath->query('//li[contains(@class,"hl-pager-number")]');
        $this->assertCount(3, $numbers);
        $this->assertSame(['4', '5', '6'], array_map(static function (\DOMNode $node): string {
            return trim($node->textContent);
        }, iterator_to_array($numbers)));
        $this->assertSame('5', $xpath->query('//a[@aria-current="page"]')->item(0)->textContent);
        foreach ($xpath->query('//a') as $link) {
            parse_str((string)parse_url($link->getAttribute('href'), PHP_URL_QUERY), $query);
            $this->assertSame('2026', $query['TransactionsSearch']['year']);
            $this->assertSame('Casa & auto', $query['TransactionsSearch']['description']);
        }
        $this->assertSame('3', $xpath->query('//li[contains(@class,"prev")]/a')->item(0)->getAttribute('data-page'));
        $this->assertStringNotContainsString('fa-angles-', $html);
    }

    public function testFirstAndLastPagesHaveDisabledControls(): void
    {
        $first = $this->parse($this->render(0));
        $this->assertCount(2, $first->query('//li[contains(@class,"disabled")]/span[@aria-disabled="true"]'));
        $this->assertCount(0, $first->query('//li[contains(@class,"disabled")]/a'));
        $last = $this->parse($this->render(49));
        $this->assertCount(2, $last->query('//li[contains(@class,"disabled")]/span[@aria-disabled="true"]'));
        $this->assertSame('50', $last->query('//a[@aria-current="page"]')->item(0)->textContent);
    }

    public function testSinglePageIsHidden(): void
    {
        $this->assertSame('', $this->render(0, 1));
    }

    private function render(int $page, int $total = 1000): string
    {
        return LinkPager::widget([
            'registerLinkTags' => false,
            'pagination' => new Pagination([
                'page' => $page, 'pageSize' => 20, 'totalCount' => $total,
                'route' => 'transactions/index',
                'params' => ['TransactionsSearch' => ['year' => '2026', 'description' => 'Casa & auto']],
                'urlManager' => new UrlManager(['enablePrettyUrl' => true, 'showScriptName' => false, 'baseUrl' => '']),
            ]),
        ]);
    }

    private function parse(string $html): \DOMXPath
    {
        $document = new \DOMDocument();
        $document->loadHTML($html);
        return new \DOMXPath($document);
    }
}
