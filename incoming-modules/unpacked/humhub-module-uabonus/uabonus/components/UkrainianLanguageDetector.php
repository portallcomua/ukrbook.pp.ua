<?php
namespace humhub\modules\uabonus\components;

/**
 * Евристичний детектор української мови.
 * Повертає відсоток "українськості" тексту (0..100) без зовнішніх сервісів.
 *
 * Логіка:
 *  - рахуємо літери кирилиці та латиниці;
 *  - маркери української: і, ї, є, ґ, апостроф, характерні закінчення/слова;
 *  - маркери російської: ы, ъ, ё, э + стоп-слова (что, это, для, если, тоже...);
 *  - латиниця понижує оцінку (транслітерація/англійська).
 */
class UkrainianLanguageDetector
{
    private const UA_LETTERS = ['і','ї','є','ґ'];
    private const RU_LETTERS = ['ы','ъ','ё','э'];
    private const UA_WORDS = [
        'що','це','або','щоб','його','дуже','також','тільки','наприклад','адже','який','яка','яке','які','маємо','треба','можна','зараз','вже','наш','наша','дякую','будь','ласка',
        'але','та','бо','аби','ніж','поміж','понад','завдяки','звісно','власне','зокрема','водночас','отже','тож','навіть','причому','звідси','ось','отак',
        'сьогодні','вчора','позавчора','післязавтра','вранці','увечері','щодня','щотижня','щомісяця','вподобайка','допис','дописи','коментарі','спільнота','читачі','книгарня','книжка','книжки','українською','український','українська','українське','українські',
        'мій','моя','моє','мої','твій','твоя','твоє','твої','свій','своя','своє','свої','ваш','ваша','ваше','ваші','їхній','їхня','їхнє','їхні','кому','ким','чим','котрий','котра','котре','котрі',
        'пишу','пишемо','читаю','читаємо','говорити','читати','працює','працюють','допомогти','зробити','потрібно','людина','люди','друзі'
    ];
    private const RU_WORDS = [
        'что','это','или','чтобы','его','очень','также','только','например','ведь','который','которая','которое','которые','нужно','можно','сейчас','уже','наш','спасибо','пожалуйста','если','тоже',
        'такой','такая','такое','такие','почему','потому','потом','сначала','вообще','конечно','всегда','здесь','где','когда','которых','которому','которым','которую','которой'
    ];

    /** @return array{ratio: float, cyrillic: int, latin: int, chars: int} */
    public static function analyze(string $text): array
    {
        $text = trim(strip_tags($text));
        $lower = mb_strtolower($text, 'UTF-8');
        $chars = mb_strlen($lower, 'UTF-8');

        if ($chars === 0) {
            return ['ratio' => 0.0, 'cyrillic' => 0, 'latin' => 0, 'chars' => 0];
        }

        $cyr = preg_match_all('/[\x{0400}-\x{04FF}]/u', $lower);
        $lat = preg_match_all('/[a-z]/iu', $lower);
        $letters = $cyr + $lat;
        if ($letters === 0) {
            return ['ratio' => 0.0, 'cyrillic' => 0, 'latin' => 0, 'chars' => $chars];
        }

        // База: частка кирилиці серед усіх літер
        $ratio = ($cyr / $letters) * 100;

        // Штраф за російські маркери
        $ruHits = 0;
        foreach (self::RU_LETTERS as $l) { $ruHits += mb_substr_count($lower, $l); }
        $uaHits = 0;
        foreach (self::UA_LETTERS as $l) { $uaHits += mb_substr_count($lower, $l); }
        $uaHits += mb_substr_count($lower, "'") + mb_substr_count($lower, '’');

        $words = preg_split('/[^\p{L}\']+/u', $lower, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $wordCount = max(count($words), 1);
        $uaWordHits = count(array_intersect($words, self::UA_WORDS));
        $ruWordHits = count(array_intersect($words, self::RU_WORDS));

        $uaScore = $uaHits + $uaWordHits * 2;
        $ruScore = $ruHits * 2 + $ruWordHits * 3;

        if ($uaScore + $ruScore > 0) {
            $marker = ($uaScore / ($uaScore + $ruScore)) * 100;
            // Змішуємо базову кириличність із маркерною оцінкою
            $ratio = $ratio * 0.4 + $marker * 0.6;
        } elseif ($cyr > 0) {
            // Кирилиця без маркерів — нейтрально, не караємо і не завищуємо
            $ratio = min($ratio, 60);
        }

        // Довгі тексти без жодного українського маркера — підозра
        if ($wordCount > 15 && $uaScore === 0) {
            $ratio = min($ratio, 40);
        }

        return [
            'ratio' => round(max(0, min(100, $ratio)), 2),
            'cyrillic' => (int)$cyr,
            'latin' => (int)$lat,
            'chars' => $chars,
        ];
    }

    public static function ratio(string $text): float
    {
        return self::analyze($text)['ratio'];
    }
}
