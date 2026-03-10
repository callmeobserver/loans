<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use app\models\LoanRequest;

/**
 * ProcessorController обрабатывает заявки на займ.
 *
 * GET /processor?delay=N
 *
 * Эндпоинт может вызываться параллельно.
 * Для целостности используются транзакции,
 * гарантирует что у одного пользователя не может быть более одной одобренной заявки.
 */
class ProcessorController extends Controller
{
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
     * Обработка всех ожидающих заявок на займ.
     *
     * Для каждой заявки:
     * 1) Эмулируем задержку принятия решения (sleep).
     * 2) В транзакции проверяем и устанавливаем статус.
     * 3) 10% вероятность одобрения, 90% отклонения.
     * 4) У пользователя не может быть более одной одобренной заявки.
     *
     * @return array результат операции
     */
    public function actionIndex(): array
    {
        $delay = (int)Yii::$app->request->get('delay', 0);

        // Получаем все заявки в статусе pending
        $pendingRequests = LoanRequest::find()
            ->where(['status' => LoanRequest::STATUS_PENDING])
            ->all();

        $db = Yii::$app->db;

        foreach ($pendingRequests as $loanRequest) {
            // Эмуляция продолжительного времени принятия решения
            if ($delay > 0) {
                sleep($delay);
            }

            // Транзакция с изоляцией для предотвращения одновременного одобрения заявок одного пользователя
            $transaction = $db->beginTransaction(\yii\db\Transaction::SERIALIZABLE);

            try {
                // Перечитываем заявку, она могла быть уже обработана другим процессом
                $freshRequest = LoanRequest::findOne([
                    'id' => $loanRequest->id,
                    'status' => LoanRequest::STATUS_PENDING,
                ]);

                if ($freshRequest === null) {
                    // Заявка уже обработана другим параллельным процессом
                    $transaction->commit();
                    continue;
                }

                // 10% вероятность одобрения
                $isApproved = (mt_rand(1, 100) <= 10);

                if ($isApproved) {
                    // Нет ли у пользователя уже одобренной заявки
                    $hasApproved = LoanRequest::find()
                        ->where([
                        'user_id' => $freshRequest->user_id,
                        'status' => LoanRequest::STATUS_APPROVED,
                    ])
                        ->exists();

                    // Если уже есть одобренная то отклоняем текущую
                    $freshRequest->status = $hasApproved
                        ?LoanRequest::STATUS_DECLINED
                        : LoanRequest::STATUS_APPROVED;
                }
                else {
                    $freshRequest->status = LoanRequest::STATUS_DECLINED;
                }

                $freshRequest->save(false);
                $transaction->commit();
            }
            catch (\yii\db\Exception $e) {
                // serialization failure
                $transaction->rollBack();
                Yii::warning(
                    "Serialization failure processing request #{$loanRequest->id}: " . $e->getMessage(),
                    __METHOD__
                );
            }
            catch (\Exception $e) {
                $transaction->rollBack();
                Yii::error(
                    "Error processing request #{$loanRequest->id}: " . $e->getMessage(),
                    __METHOD__
                );
            }
        }

        return ['result' => true];
    }
}
