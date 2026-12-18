# UKRBook Fixed Pack v0.3 — виправлений збірник

## 1. Чому впав сайт
Тема UaFacebook 0.1 містила власний layout `views/layouts/main.php`, який
перевизначав `@humhub/views/layouts/main.php` і водночас викликав
`beginContent('@humhub/views/layouts/main.php')`. Yii підміняє цей шлях на файл
самої теми → нескінченна рекурсія → «An internal server error occurred».
Додатково там був неіснуючий метод `$theme->variable()` і застарілі віджети.

**У v0.3 layout-файлів у темі немає взагалі.** Весь вигляд Facebook —
чистий CSS поверх штатної розмітки HumHub, тому впасти вона не може.

## 2. Як повернути сайт прямо зараз
`protected/config/web.php` — повний код:

```php
<?php
/**
 * This file provides to overwrite the default HumHub / Yii configuration by your local Web environments
 */
return [
    'components' => [
        'view' => [
            'theme' => [
                'name' => 'HumHub',
            ],
        ],
    ],
];
```

Це примусово вмикає стандартну тему. Після того як сайт відкриється,
краще прибрати цей блок (повернути `return [];`) і вибрати тему в адмінці.

Альтернатива через базу даних:
```sql
UPDATE setting SET value='HumHub' WHERE module_id='base' AND name='theme';
```
Потім обов'язково очистити кеш: видалити вміст `protected/runtime/cache`.

## 3. Що куди класти
```
themes/UaFacebook/            ← з теки themes цього архіву
protected/modules/ukrbook-core/
protected/modules/uabonus/
protected/modules/uadislike/
```
Права: `chown -R www-data:www-data themes protected/modules`
Кеш: очистити `protected/runtime/cache`.

## 4. Порядок увімкнення (по одному, перевіряючи сайт після кожного кроку)
1. Адміністрування → Модулі → **UKRBook Core** → Увімкнути (кнопка «Поділитися»).
2. Модулі → **UA Dislike** → Увімкнути (кнопка «Не подобається»).
3. Модулі → **UA Bonus** → Увімкнути (мовні бонуси, гаманець, магазин винагород) → Налаштувати.
4. Оформлення → Тема → **UKRBook — UA Facebook** → Зберегти.

Якщо на якомусь кроці з'явиться помилка — вимкніть саме цей модуль
(або перейменуйте його теку) і надішліть останні рядки з
`protected/runtime/logs/app.log`.

## 5. Що всередині
- `themes/UaFacebook` — виправлена тема 0.3.0 (CSS-only, прапор під шапкою, картки, кольори UKRBook).
- `modules/ukrbook-core` — модуль поширення дописів з Master Pack v0.2 (події зроблені безпечними).
- `modules/uabonus` — мовні бонуси: детектор української, гаманець, історія, винагороди, адмінка.
- `modules/uadislike` — дизлайки.
- `brand/` — логотипи, іконка, банери (SVG + PNG).
- `03_instructions_and_texts/`, `04_full_project_docs/` — тексти, правила, приватність, AdSense, чек-лист.

## 6. Логотип
`themes/UaFacebook/images/logo.png` — це `ukrbook-icon.png` з брендпаку.
Основний логотип сайту краще ставити в Адміністрування → Оформлення → Логотип
(файл `brand/ukrbook-logo-horizontal.png`). Тема автоматично зменшує його до 34px.
