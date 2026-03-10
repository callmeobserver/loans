<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use app\models\LoanRequest;

/**
 * RequestsController обрабатывает подачу заявок на займ.
 *
 * POST /requests
 */
class RequestsController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public $enableCsrfValidation = false;

    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
    {
        return [
            'contentNegotiator' => [
                'class' => \yii\filters\ContentNegotiator::class ,
                'formats' => [
                    'application/json' => Response::FORMAT_JSON,
                ],
            ],
        ];
    }

    /**
     * Создание новой заявки на займ.
     *
     * Принимает JSON:
     * {
     *   "user_id": <int>,
     *   "amount": <int>,
     *   "term": <int>
     * }
     *
     * Проверяет валидность входных данных и отсутствие одобренных заявок у пользователя
     *
     * @return array результат операции
     */
    public function actionCreate(): array
    {
        $request = Yii::$app->request;

        $model = new LoanRequest();
        $model->user_id = $request->getBodyParam('user_id');
        $model->amount = $request->getBodyParam('amount');
        $model->term = $request->getBodyParam('term');
        $model->status = LoanRequest::STATUS_PENDING;

        // Валидация входных данных
        if (!$model->validate(['user_id', 'amount', 'term'])) {
            Yii::$app->response->statusCode = 400;
            return ['result' => false];
        }

        // У пользователя не должно быть одобренных заявок
        if (LoanRequest::hasApprovedRequest((int)$model->user_id)) {
            Yii::$app->response->statusCode = 400;
            return ['result' => false];
        }

        // Сохранение заявки
        if ($model->save(false)) {
            Yii::$app->response->statusCode = 201;
            return [
                'result' => true,
                'id' => $model->id,
            ];
        }

        Yii::$app->response->statusCode = 400;
        return ['result' => false];
    }
}
