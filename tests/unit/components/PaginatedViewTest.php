<?php

declare(strict_types=1);

namespace tests\unit\components;

use app\components\PaginatedView;
use app\widgets\LinkPager;
use Codeception\Test\Unit;
use Yii;
use yii\data\ArrayDataProvider;
use yii\data\Pagination;
use yii\helpers\FileHelper;

class PaginatedViewTest extends Unit
{
    private $originalApplication;
    private $originalContainer;
    private string $temporaryPath;

    protected function _before(): void
    {
        $this->originalApplication = Yii::$app;
        $this->originalContainer = Yii::$container;
        Yii::$container = new \yii\di\Container();
        $root = dirname(__DIR__, 3);
        $config = require $root . '/config/web.php';
        $this->temporaryPath = sys_get_temp_dir() . '/homeledger-global-pager-' . bin2hex(random_bytes(6));
        FileHelper::createDirectory($this->temporaryPath);
        new \yii\web\Application([
            'id' => 'pager-tests', 'basePath' => $root, 'runtimePath' => $this->temporaryPath,
            'aliases' => $config['aliases'], 'container' => $config['container'],
            'params' => ['bsVersion' => '5.x'], 'modules' => $config['modules'],
            'components' => [
                'view' => $config['components']['view'],
                'request' => [
                    'cookieValidationKey' => 'pager-tests', 'scriptFile' => $root . '/web/index.php',
                    'scriptUrl' => '/index.php', 'baseUrl' => '', 'url' => '/site/index',
                    'hostInfo' => 'http://homeledger.test',
                ],
                'urlManager' => ['enablePrettyUrl' => true, 'showScriptName' => false, 'baseUrl' => ''],
                'assetManager' => array_merge($config['components']['assetManager'], ['basePath' => $this->temporaryPath, 'baseUrl' => '/assets']),
            ],
        ]);
        Yii::$app->controller = new \yii\web\Controller('site', Yii::$app);
    }

    protected function _after(): void
    {
        Yii::$app = $this->originalApplication;
        Yii::$container = $this->originalContainer;
        FileHelper::removeDirectory($this->temporaryPath);
    }

    public function testContainerSuppliesSharedPager(): void
    {
        foreach ([\yii\widgets\LinkPager::class, \yii\bootstrap5\LinkPager::class] as $class) {
            $this->assertInstanceOf(LinkPager::class, Yii::createObject(['class' => $class, 'pagination' => new Pagination()]));
        }
        $this->assertInstanceOf(PaginatedView::class, Yii::$app->view);
    }

    public function testLoginAndApplicationUseOneThemeAndBootstrapRuntime(): void
    {
        $view = Yii::$app->view;
        \app\assets\AppThemeAsset::register($view);
        \app\assets\AppLoginPageAsset::register($view);
        \app\assets\SiteAdminSignupAsset::register($view);
        $this->assertInstanceOf(\app\assets\TablerAsset::class, $view->assetBundles[\yii\bootstrap5\BootstrapAsset::class]);
        $styles = [];
        $scripts = [];
        foreach ($view->assetBundles as $bundle) {
            foreach ($bundle->css as $style) $styles[] = basename(is_array($style) ? $style[0] : $style);
            foreach ($bundle->js as $script) $scripts[] = basename(is_array($script) ? $script[0] : $script);
        }
        $this->assertSame(1, count(array_keys($styles, 'tabler.min.css', true)));
        $this->assertNotContains('bootstrap.css', $styles);
        $this->assertNotContains('adminlte.css', $styles);
        $this->assertSame(1, count(array_keys($scripts, 'bootstrap.bundle.js', true)));
        $this->assertNotContains('tabler.js', $scripts);
        $this->assertArrayNotHasKey('yii\\bootstrap4\\BootstrapAsset', $view->assetBundles);
    }

    public function testListAndNestedPartialGetOnlyOnePager(): void
    {
        $provider = $this->provider();
        $provider->prepare();
        $output = '<p>List</p>';
        Yii::$app->view->afterRender('list.php', ['dataProvider' => $provider], $output);
        Yii::$app->view->afterRender('outer.php', ['dataProvider' => $provider], $output);
        $this->assertSame(1, substr_count($output, 'class="pagination hl-pager"'));
        $this->assertStringContainsString('hl-page-navigation', $output);
    }

    public function testViewFileRenderingAutomaticallyAppendsPager(): void
    {
        $file = $this->temporaryPath . '/list.php';
        file_put_contents($file, '<?php foreach ($dataProvider->getModels() as $row) { echo "<p>" . (int)$row["number"] . "</p>"; }');
        $output = Yii::$app->view->renderFile($file, ['dataProvider' => $this->provider()]);
        $this->assertSame(1, substr_count($output, 'class="pagination hl-pager"'));
        $this->assertStringContainsString('hl-page-navigation', $output);
    }

    /** @dataProvider gridClasses */
    public function testGridRetainsOwnPagerInsidePjaxWithoutDuplicate(string $class): void
    {
        $provider = $this->provider();
        ob_start();
        \yii\widgets\Pjax::begin(['id' => 'pager-test-pjax']);
        echo $class::widget(['dataProvider' => $provider, 'columns' => ['number']]);
        \yii\widgets\Pjax::end();
        $output = ob_get_clean();
        Yii::$app->view->afterRender('grid.php', ['dataProvider' => $provider], $output);
        $this->assertSame(1, substr_count($output, 'class="pagination hl-pager"'));
        $this->assertStringNotContainsString('hl-page-navigation', $output);
        $document = new \DOMDocument();
        $document->loadHTML($output);
        $xpath = new \DOMXPath($document);
        $this->assertCount(1, $xpath->query('//*[@id="pager-test-pjax"]//ul[contains(@class,"hl-pager")]'));
    }

    public function gridClasses(): array
    {
        return [[\yii\grid\GridView::class], [\kartik\grid\GridView::class]];
    }

    public function testPreviewPaginationAndIndependentProviders(): void
    {
        $provider = $this->provider();
        $provider->prepare();
        $output = '<p>Preview</p>';
        Yii::$app->view->afterRender('preview.php', ['pager' => $provider->getPagination()], $output);
        $second = $this->provider();
        $second->prepare();
        Yii::$app->view->afterRender('other.php', ['dataProvider' => $second], $output);
        $this->assertSame(2, substr_count($output, 'class="pagination hl-pager"'));
    }

    public function testMissingDisabledAndSinglePagePaginationStayHidden(): void
    {
        $output = '<p>No pager</p>';
        foreach ([[], ['pager' => new Pagination(['totalCount' => 1])], ['dataProvider' => new ArrayDataProvider(['pagination' => false])]] as $params) {
            Yii::$app->view->afterRender('single.php', $params, $output);
        }
        $this->assertSame('<p>No pager</p>', $output);
    }

    private function provider(): ArrayDataProvider
    {
        return new ArrayDataProvider([
            'allModels' => array_map(static fn(int $number): array => ['number' => $number], range(1, 40)),
            'pagination' => ['pageSize' => 10, 'route' => 'site/index', 'params' => []],
        ]);
    }
}
