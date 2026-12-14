<?php

declare(strict_types=1);

namespace app\components;

use Yii;
use yii\data\DataProviderInterface;
use yii\data\Pagination;
use yii\helpers\Html;
use yii\widgets\LinkPager;

class PaginatedView extends \yii\web\View
{
    private ?\SplObjectStorage $renderedPaginations = null;

    public function markPaginationRendered(Pagination $pagination): void
    {
        if ($this->renderedPaginations === null) {
            $this->renderedPaginations = new \SplObjectStorage();
        }
        $this->renderedPaginations->attach($pagination);
    }

    public function afterRender($viewFile, $params, &$output)
    {
        $provider = $params['dataProvider'] ?? null;
        $pagination = $params['pager'] ?? ($provider instanceof DataProviderInterface ? $provider->getPagination() : null);
        if ($pagination instanceof Pagination && $pagination->getPageCount() > 1
            && ($this->renderedPaginations === null || !$this->renderedPaginations->contains($pagination))) {
            $output .= Html::tag('nav', LinkPager::widget(['pagination' => $pagination, 'view' => $this]), [
                'class' => 'hl-page-navigation',
                'aria-label' => Yii::t('app', 'Pages'),
            ]);
        }
        parent::afterRender($viewFile, $params, $output);
    }
}
