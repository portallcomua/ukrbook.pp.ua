# Тема UaFacebook 0.3.0 (виправлена)

## Що було не так у 0.1
1. `views/layouts/main.php` теми перевизначав `@humhub/views/layouts/main.php`
   і водночас викликав `beginContent('@humhub/views/layouts/main.php')`.
   Тема Yii підміняє цей шлях на власний файл → нескінченна рекурсія →
   «An internal server error occurred».
2. Виклик `Yii::$app->view->theme->variable(...)` — такого методу в Yii немає (фатальна помилка).
3. Використання віджетів `humhub\widgets\TopMenu` / `TopMenuRightWidget`, які переїхали
   в нових версіях HumHub.
4. Логотип був файлом-заглушкою `logo.png.txt`.

## Що зроблено
Тема більше не має жодного PHP-layout. Увесь вигляд Facebook зроблено на CSS
поверх штатної розмітки HumHub. Ризику падіння сайту немає.

## Встановлення
1. Скопіювати теку `UaFacebook` у `themes/` (тобто `themes/UaFacebook/theme.json`).
2. Права: `chown -R www-data:www-data themes/UaFacebook`.
3. Очистити кеш: видалити вміст `protected/runtime/cache` та
   Адміністрування → Налаштування → Інше → «Очистити кеш».
4. Адміністрування → Оформлення → Тема → **UKRBook — UA Facebook** → Зберегти.

## Якщо сайт впав
Виконати в БД:
```sql
UPDATE setting SET value='HumHub' WHERE module_id='base' AND name='theme';
```
і почистити `protected/runtime/cache`.
