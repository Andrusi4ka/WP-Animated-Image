# WP Animated Image: інструкції для нового чату

Власний плагін WordPress: декоративні анімовані зображення для секцій. Автор Relevant AS,
репозиторій `Andrusi4ka/WP-Animated-Image`. Цей файл і `docs/` не потрапляють у реліз
(`export-ignore` у `.gitattributes`); `README.md` потрапляє: з нього маяк бере скріншоти.

## Як працювати з користувачем

- Відповідай українською.
- Ідеї й «чи можемо ми…» — обговорення: план + порада, код лише після «так / давай / зроби».
- Коміти: автор і комітер **Relevant AS** (налаштовано в `.git/config` цієї копії); автор плагіна
  в заголовку — теж Relevant AS. Комітить і пушить лише на прохання. Одна гілка — `main`.
- **Адаптивність — як у WP Swiper**: маленькі іконки екранів у рядку назви кожного поля, один
  екран на весь редактор, зелена крапка = своє значення, порожнє = успадковане. Не вигадувати
  інших схем (окремі панелі на екран уже відхилено).
- Не оновлювати плагін через WordPress на сайті з робочою копією: копія з `.git` оновлень не
  отримує (`wpai_is_working_copy()`) — не прибирати.

## Як влаштовано

- Тип запису `wpai_animation`, налаштування — один масив у meta `_wpai_settings`:
  `image_id`, `container` і `devices[desktop|tablet|mobile][…]` з усіма полями
  `WPAI_Settings::FIELDS`. Порожнє на tablet / mobile = успадкувати. Збережене у 1.0 (рух, шар,
  обрізка спільні) переноситься в desktop при читанні (`WPAI_Settings::migrate()`).
- `includes/class-wpai-render.php` — шорткод: `<style>` зі змінними `--wpai-*` для кожного екрана
  (media 1024 / 767) і `data-wpai-screens` (блукання й обрізка для `frontend.js`).
  Розмітка `.wpai > .wpai__pos > .wpai__move > .wpai__spin > img`.
- `assets/js/frontend.js` — без залежностей: переносить `.wpai` у контейнер, блукання через Web
  Animations API (transform), перемикання за matchMedia, пауза поза екраном, reduced motion.
- **Firefox (тремтіння)**: `.wpai__move` / `.wpai__spin` — `will-change: transform` +
  `backface-visibility`, keyframes з `translateZ(0)`, на `img` прозорий `outline`. Не прибирати.
- `includes/class-wpai-admin.php` — `field()` малює поле з іконками екранів і значенням на кожен
  екран (`.wpai-dev[data-device]`); `assets/js/admin.js` — `setDevice()` один на весь редактор
  (`localStorage wpaiDevice`), `syncField()` — плейсхолдери, крапки, успадкований вибір.
- Оновлення: Plugin Update Checker 5.7 у `vendor/` (як у WP Swiper), реліз — тег `vX.Y.Z` →
  `.github/workflows/release.yml` збирає `wp-animated-image.zip` через `git archive`
  і `update.json` (`.github/update-json.php`). Сайти читають `update.json`, а не API GitHub
  (там ліміт 60 запитів на годину з сервера). Обидва файли в релізі обов'язкові.
- `beacon/` — звіти до центру Relevant (Plugin Monitor). Папка однакова в усіх плагінах: тут її не
  змінювати, надто `public_key` і `address_file` у `beacon/config.php`.
- `uninstall.php` — видаляє анімації й `external_updates-wp-animated-image`.

## Ще не зроблено

- Кілька шарів (картинок) в одному пресеті.
- Тести PHPUnit / Playwright у репозиторії (поки перевірки — тимчасові скрипти поза репозиторієм).
- Переклад (`.pot`).
