# Тема UaFacebook для HumHub 1.17

## Встановлення
1. Розпакуйте теку `UaFacebook` у `<humhub>/themes/`.
2. Адмінка → Налаштування → Вигляд → Тема → оберіть **UA Facebook Theme**.
3. Замініть `images/logo.png` на свій логотип (рекомендовано 34px висоти, PNG з прозорістю).

## Структура
- `less/` — джерела стилів (змінні кольорів у `variables.less`).
- `css/theme.css` — файл, який реально підвантажує HumHub (fallback, вже скомпільований).
- `views/layouts/main.php` — шапка + смуга прапора + три колонки.
- `views/layouts/_sidebar-left.php` — ліве меню (редагуйте список пунктів).
- `views/layouts/_sidebar-right.php` — права колонка з віджетом бонусів.

## Нотатки
- Смуга прапора вмикається параметром `uaFlagBar` у `config.php`.
- Кнопки лайк/дизлайк стилізуються класами `.ua-action-btn` / `.ua-dislike` (їх рендерить модуль `uabonus`/`uadislike`).
