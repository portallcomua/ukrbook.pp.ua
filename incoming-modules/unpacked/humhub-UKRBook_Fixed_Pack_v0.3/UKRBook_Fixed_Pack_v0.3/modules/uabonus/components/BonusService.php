<?php
namespace humhub\modules\uabonus\components;

use Yii;
use humhub\modules\uabonus\models\BonusWallet;
use humhub\modules\uabonus\models\BonusTransaction;

/**
 * Єдина точка нарахування/списання балів.
 * Усі коефіцієнти читаються з налаштувань модуля (адмінка).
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
        if ($wallet === null) {
            $wallet = new BonusWallet(['user_id' => $userId, 'balance' => 0, 'lifetime_earned' => 0]);
            $wallet->save(false);
        }
        return $wallet;
    }

    /** Скільки вже нараховано за період (для лімітів). */
    public static function earnedSince(int $userId, string $since): float
    {
        return (float)BonusTransaction::find()
            ->where(['user_id' => $userId])
            ->andWhere(['>', 'amount', 0])
            ->andWhere(['>=', 'created_at', $since])
            ->sum('amount');
    }

    /**
     * Нараховує бали за текст із урахуванням мови, порогів і лімітів.
     * @return BonusTransaction|null транзакція або null, якщо нічого не нараховано
     */
    public static function awardForText(int $userId, string $text, string $source, ?int $objectId = null, ?string $objectModel = null): ?BonusTransaction
    {
        $cfg = self::settings();
        $analysis = UkrainianLanguageDetector::analyze($text);

        if ($analysis['chars'] < $cfg['minChars'] || $analysis['ratio'] < $cfg['minUaRatio']) {
            return null;
        }

        $base = $source === 'comment' ? $cfg['pointsPerComment'] : $cfg['pointsPerPost'];
        $amount = $cfg['proportional'] ? $base * ($analysis['ratio'] / 100) : $base;
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return null;
        }

        $amount = self::applyLimits($userId, $amount, $cfg);
        if ($amount <= 0) {
            return null;
        }

        return self::credit($userId, $amount, $source, [
            'ua_ratio' => $analysis['ratio'],
            'object_id' => $objectId,
            'object_model' => $objectModel,
        ]);
    }

    private static function applyLimits(int $userId, float $amount, array $cfg): float
    {
        if ($cfg['dailyLimit'] > 0) {
            $today = self::earnedSince($userId, date('Y-m-d 00:00:00'));
            $amount = min($amount, max(0, $cfg['dailyLimit'] - $today));
        }
        if ($amount > 0 && $cfg['monthlyLimit'] > 0) {
            $month = self::earnedSince($userId, date('Y-m-01 00:00:00'));
            $amount = min($amount, max(0, $cfg['monthlyLimit'] - $month));
        }
        return round($amount, 2);
    }

    /** Нарахування (додатна сума). */
    public static function credit(int $userId, float $amount, string $source, array $meta = []): ?BonusTransaction
    {
        return self::write($userId, abs($amount), $source, $meta);
    }

    /** Списання (від'ємна сума). Кидає виняток, якщо не вистачає балів. */
    public static function debit(int $userId, float $amount, string $source, array $meta = []): BonusTransaction
    {
        $wallet = self::wallet($userId);
        if ($wallet->balance < $amount) {
            throw new \RuntimeException(Yii::t('UabonusModule.base', 'Недостатньо бонусів на рахунку.'));
        }
        return self::write($userId, -abs($amount), $source, $meta);
    }

    private static function write(int $userId, float $amount, string $source, array $meta): ?BonusTransaction
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            $wallet = self::wallet($userId);
            $wallet->balance = round($wallet->balance + $amount, 2);
            if ($amount > 0) {
                $wallet->lifetime_earned = round($wallet->lifetime_earned + $amount, 2);
            }
            $wallet->save(false);

            $record = new BonusTransaction([
                'user_id' => $userId,
                'amount' => $amount,
                'balance_after' => $wallet->balance,
                'source' => $source,
                'ua_ratio' => $meta['ua_ratio'] ?? null,
                'object_id' => $meta['object_id'] ?? null,
                'object_model' => $meta['object_model'] ?? null,
                'note' => $meta['note'] ?? null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $record->save(false);
            $tx->commit();
            return $record;
        } catch (\Throwable $e) {
            $tx->rollBack();
            Yii::error('uabonus: ' . $e->getMessage(), 'uabonus');
            return null;
        }
    }
}
