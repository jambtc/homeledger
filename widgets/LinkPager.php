<?php

declare(strict_types=1);

namespace app\widgets;

use app\components\PaginatedView;
use Yii;
use yii\helpers\Html;

class LinkPager extends \yii\widgets\LinkPager
{
    public $options = ['class' => 'pagination hl-pager'];
    public $linkContainerOptions = ['class' => 'page-item'];
    public $linkOptions = ['class' => 'page-link'];
    public $disabledListItemSubTagOptions = ['tag' => 'span', 'class' => 'page-link', 'aria-disabled' => 'true'];
    public $pageCssClass = 'hl-pager-number';
    public $firstPageCssClass = 'hl-pager-first';
    public $lastPageCssClass = 'hl-pager-last';
    public $maxButtonCount = 3;

    public function init()
    {
        parent::init();
        foreach ([
            'firstPageLabel' => ['angle-double-left', 'First'],
            'prevPageLabel' => ['chevron-left', 'Previous page'],
            'nextPageLabel' => ['chevron-right', 'Next page'],
            'lastPageLabel' => ['angle-double-right', 'Last'],
        ] as $property => [$icon, $label]) {
            $this->$property = '<i class="fas fa-' . $icon . '" aria-hidden="true"></i>'
                . Html::tag('span', Html::encode(Yii::t('app', $label)), ['class' => 'visually-hidden']);
        }
    }

    public function run()
    {
        parent::run();
        if (Yii::$app !== null) {
            $view = $this->getView();
            if ($view instanceof PaginatedView) {
                $view->markPaginationRendered($this->pagination);
            }
        }
    }

    protected function renderPageButton($label, $page, $class, $disabled, $active)
    {
        $originalOptions = $this->linkOptions;
        $this->linkOptions['title'] = trim(strip_tags((string)$label));
        if ($active) {
            $this->linkOptions['aria-current'] = 'page';
        }
        try {
            return parent::renderPageButton($label, $page, $class, $disabled, $active);
        } finally {
            $this->linkOptions = $originalOptions;
        }
    }
}
