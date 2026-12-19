<?php
namespace humhub\modules\uabonus\components;

use Yii;
use humhub\modules\uabonus\models\BonusWallet;
use humhub\modules\uabonus\models\BonusTransaction;

/**
 * Єдина точка нарахування/списання балів.
 * Баланс блокується на рівні БД; повторна подія для того самого об'єкта
 * не створює повторного нарахування.
 */
class BonusService
{
    public static function settings(): array
    {
        return Yii::$app->getModule('uabonus')->getSettingsArray();
    }

    public static function wallet(int $userId): BonusWallet
    {
        $wallet = BonusWallet::findOne(['user_id' => $userId]);
        if ($wallet !== null) {
            return $wallet;
        }

        $wallet = new BonusWallet(['user_id' => $userId, 'balance' => 0, 'lifetime_earned' => 0]);
        try {
            $wallet->save(false);
        } catch (\yii\db\IntegrityException $e) {
            // Інший паралельний запит міг створити гаманець першим.
            $wallet = BonusWallet::findOne(['user_id' => $userId]);
            if ($wallet === null) {
                throw $e;
            }
        }
        return $wallet;
    }

    public static function earnedSince(int $userId, string $since): float
    {
        return (float)BonusTransaction::find()
            ->where(['user_id' => $userId])
            ->andWhere(['>', 'amount', 0])
            ->andWhere(['>=', 'created_at', $since])
            ->sum('amount');
    }

    public static function awardForText(int $userId, string $text, string $source, ?int $objectId = null, ?string $objectModel = null): ?BonusTransaction
    {
        $cfg = self::settings();
        $analysis = UkrainianLanguageDetector::analyze($text);
        if ($analysis['chars'] < $cfg['minChars'] || $analysis['ratio'] < $cfg['minUaRatio']) {
            return null;
        }

        $base = $source === 'comment' ? $cfg['pointsPerComment'] : $cfg['pointsPerPost'];
        $amount = round($cfg['proportional'] ? $base * ($analysis['ratio'] / 100) : $base, 2);
        if ($amount <= 0) {
            return null;
        }

        return self::credit($userId, $amount, $source, [
            'ua_ratio' => $analysis['ratio'],
            'object_id' => $objectId,
            'object_model' => $objectModel,
        ]);
    }

    private static function earnedSinceLocked(int $userId, string $since): float
    {
        // FOR UPDATE робить поточне читання InnoDB навіть у REPEATABLE READ,
        // тому враховує бонуси транзакції, яка щойно звільнила блокування гаманця.
        $amounts = BonusTransaction::find()
            ->select('amount')
            ->where(['user_id' => $userId])
            ->andWhere(['>', 'amount', 0])
            ->andWhere(['>=', 'created_at', $since])
            ->forUpdate()
            ->column();
        return array_sum(array_map('floatval', $amounts));
    }

    private static function applyLimits(int $userId, float $amount, array $cfg): float
    {
        if ($cfg['dailyLimit'] > 0) {
            $today = self::earnedSinceLocked($userId, date('Y-m-d 00:00:00'));
            $amount = min($amount, max(0, $cfg['dailyLimit'] - $today));
        }
        if ($amount > 0 && $cfg['monthlyLimit'] > 0) {
            $month = self::earnedSinceLocked($userId, date('Y-m-01 00:00:00'));
            $amount = min($amount, max(0, $cfg['monthlyLimit'] - $month));
        }
        return round($amount, 2);
    }

    public static function credit(int $userId, float $amount, string $source, array $meta = []): ?BonusTransaction
    {
        return self::write($userId, abs($amount), $source, $meta, false);
    }

    public static function debit(int $userId, float $amount, string $source, array $meta = []): BonusTransaction
    {
        $record = self::write($userId, -abs($amount), $source, $meta, true);
        if ($record === null) {
            throw new \RuntimeException(Yii::t('UabonusModule.base', 'Не вдалося провести списання бонусів.'));
        }
        return $record;
    }

    private static function write(int $userId, float $amount, string $source, array $meta, bool $throwOnError): ?BonusTransaction
    {
        $db = Yii::$app->db;
        $tx = $db->beginTransaction();
        try {
            // Створюємо гаманець до блокування, якщо користувач отримує бонуси вперше.
            self::wallet($userId);
            $wallet = BonusWallet::find()->where(['user_id' => $userId])->forUpdate()->one();
            if ($wallet === null) {
                throw new \RuntimeException('Не вдалося відкрити бонусний гаманець.');
            }

            // Повторний callback HumHub для того самого допису/коментаря/лайка — без дубля.
            if (in_array($source, ['post', 'comment', 'like_received'], true) && !empty($meta['object_id']) && !empty($meta['object_model'])) {
                $existing = BonusTransaction::find()->where([
                    'user_id' => $userId,
                    'source' => $source,
                    'object_id' => $meta['object_id'],
                    'object_model' => $meta['object_model'],
                ])->forUpdate()->one();
                if ($existing !== null) {
                    $tx->commit();
                    return $existing;
                }
            }

            // Ліміти перевіряються під блокуванням гаманця: паралельні події
            // не можуть перевищити денний або місячний ліміт користувача.
            if ($amount > 0 && in_array($source, ['post', 'comment', 'like_received'], true)) {
                $cfg = self::settings();
                $amount = self::applyLimits($userId, $amount, $cfg);
                if ($amount <= 0) {
                    $tx->commit();
                    return null;
                }
            }

            $newBalance = round((float)$wallet->balance + $amount, 2);
            if ($newBalance < 0) {
                throw new \RuntimeException(Yii::t('UabonusModule.base', 'Недостатньо бонусів на рахунку.'));
            }

            $wallet->balance = $newBalance;
            if ($amount > 0) {
                $wallet->lifetime_earned = round((float)$wallet->lifetime_earned + $amount, 2);
            }
            if (!$wallet->save(false)) {
                throw new \RuntimeException('Не вдалося зберегти бонусний баланс.');
            }

            $record = new BonusTransaction([
                'user_id' => $userId,
                'amount' => $amount,
                'balance_after' => $newBalance,
                'source' => $source,
                'ua_ratio' => $meta['ua_ratio'] ?? null,
                'object_id' => $meta['object_id'] ?? null,
                'object_model' => $meta['object_model'] ?? null,
                'note' => $meta['note'] ?? null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            if (!$record->save(false)) {
                throw new \RuntimeException('Не вдалося зберегти історію бонусної операції.');
            }

            $tx->commit();
            return $record;
        } catch (\Throwable $e) {
            if ($tx->isActive) {
                $tx->rollBack();
            }
            Yii::error('uabonus: ' . $e->getMessage(), 'uabonus');
            if ($throwOnError) {
                throw $e;
            }
            return null;
        }
    }
}
