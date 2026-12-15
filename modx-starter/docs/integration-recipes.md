# Рецепты интеграции

Готовые паттерны для типового проекта: MIGX, дочерние ресурсы, медиа, хлебные крошки, формы и отладочные грабли. Примеры проверены на тестовом проекте `dom-stroy`.

## Порядок работы

1. Разобрать макет и заполнить `modx-starter/docs/tz-integration.md`.
2. Ассеты — `./modx-starter/tools/import-layout.sh`; шаблоны/чанки — в `assets/static/elements/`.
3. Описать TV в `modx-starter/tools/bootstrap/tvs.php`, клиентские данные — в `clientconfig.php`, страницы и контент — в `integration.php`.
4. `./modx-starter/tools/sync-static.sh import` — импортировать шаблоны/чанки/сниппеты/плагины.
5. `dl exec "php modx-starter/tools/site-bootstrap.php --dry-run"` — проверить валидацию и план.
6. `dl exec "php modx-starter/tools/site-bootstrap.php"` — применить.
7. `./modx-starter/tools/verify.sh` и ручная проверка в manager.

Шаблон `integration.php` — `modx-starter/tools/bootstrap/integration.example.php`. Валидация выполняется до применения и показывает все ошибки сразу.

## Ассеты из `verstka/`

```bash
./modx-starter/tools/import-layout.sh
./modx-starter/tools/import-layout.sh --google-fonts "https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap"
```

Скрипт:

- копирует файлы по явной карте `FILE_MAP` и каталоги по `DIR_MAP` (карта — в начале скрипта);
- вендорит Swiper в `assets/vendor/swiper/` (можно отключить `--no-vendor`);
- опционально скачивает Google Fonts CSS и woff2 в `assets/fonts/`, переписывая `url(...)` на локальные пути;
- проверяет все `url(...)` в `assets/css/*.css` и падает, если файла нет.

По умолчанию `css/main.css` → `assets/css/main.css`, `js/common.js` → `assets/js/site.js`, `img/` → `assets/img/`. После импорта подключите эти пути в `head`/`scripts` (Swiper — `vendor/swiper/swiper-bundle.min.css/js`).

## MIGX-поля

MIGX-TV создаётся из bootstrap. Конфигурация хранится в `input_properties` (`formtabs` и `columns` — JSON-строки).

```php
// modx-starter/tools/bootstrap/tvs.php
require_once __DIR__ . '/lib.php';

return [
    'special_offers' => [
        'type' => 'migx',
        'caption' => 'Акции',
        'source' => 'resource_media_source_name',
        'templates' => ['Home'],
        'input_properties' => starter_migx_config(
            [
                ['label', 'Метка'],
                ['title', 'Заголовок'],
                ['image', 'Изображение', 'image'],
                ['link', 'Ссылка'],
            ],
            [['image', 'Изображение'], ['title', 'Заголовок'], ['label', 'Метка']]
        ),
    ],
];
```

`starter_migx_config()` собирает JSON, отклоняет дубли полей и колонки, ссылающиеся на несуществующие поля.

Значение TV — JSON-массив объектов. Удобно собирать его в `integration.php`:

```php
$migx = static fn(array $rows): string => json_encode($rows, JSON_UNESCAPED_UNICODE);

'tv_values' => [
    'index' => [
        'special_offers' => $migx([
            ['MIGX_id' => 1, 'label' => 'Выгодно', 'title' => 'Скидки', 'image' => '/assets/img/offer.jpg', 'link' => '/#contacts'],
        ]),
    ],
],
```

Вывод в шаблоне:

```fenom
<div class="swiper-wrapper">
    {'!getImageList' | snippet : ['tvname' => 'special_offers', 'docid' => $_modx->resource.id, 'tpl' => 'tpl_special_offer']}
</div>
```

`tpl_special_offer` получает поля строки напрямую:

```fenom
<div class="slide">
    <span>{$label}</span>
    <p>{$title}</p>
    <img src="{'site_media_url' | snippet : ['file' => $image]}" alt="">
</div>
```

Требования валидатора: MIGX-значение — строка с корректным JSON, верхний уровень — массив объектов.

## Дочерние ресурсы

Для списков (услуги, портфолио, отзывы) удобнее дочерние ресурсы, а не MIGX: один источник и для списка, и для детальной страницы.

```php
// integration.php
'resources' => [
    'services' => [
        'alias' => 'uslugi',
        'pagetitle' => 'Услуги',
        'content_type' => 'HTML',
        'template_name' => 'Services',
        'parent' => 0,
        'isfolder' => 1,     // URL со слешем
        'menuindex' => 2,
    ],
    'service_demo' => [
        'alias' => 'demo',
        'pagetitle' => 'Демо-услуга',
        'content_type' => 'HTML',
        'template_name' => 'Service',
        'parent_alias' => 'uslugi',
        'isfolder' => 1,     // /uslugi/demo/
        'hidemenu' => 1,     // не в верхнем меню
        'menuindex' => 0,
    ],
],
'resource_ids' => [
    'services_container_id' => 'uslugi',
],
```

Правила:

- порядок автоматически сортируется по `parent_alias`; циклы и ресурс-родитель самого себя — ошибка;
- `template_name` должен уже существовать после `sync-static.sh import`;
- `isfolder=1` нужен HTML-страницам с URL, заканчивающимся `/`;
- `resource_ids` превращает alias контейнера в системную настройку для шаблонов;
- `menuindex` назначается по порядку внутри parent, если не задан явно;
- `class_key` можно задавать коротко: `weblink`, `symlink`, `staticresource`, `document`.

Список:

```fenom
{'!pdoResources' | snippet : [
    'parents' => $_modx->config.services_container_id,
    'depth' => 1,
    'limit' => 0,
    'sortby' => 'menuindex',
    'sortdir' => 'ASC',
    'includeTVs' => 'service_image',
    'showHidden' => 1,
    'tpl' => 'tpl_service_item'
]}
```

## `site_media_url`

Приводит значение файлового/image-TV к URL:

- `https://...` и `/assets/...` возвращает как есть;
- голое имя файла склеивает с папкой ресурса (`ResourceMediaPath`);
- `docid` можно передать явно.

```fenom
{set $tv = $_modx->getResource($_modx->resource.id, ['includeTVs' => 'hero_image'])}
<img src="{'site_media_url' | snippet : ['file' => $tv.hero_image]}" alt="">
```

В MIGX-строке:

```fenom
<img src="{'site_media_url' | snippet : ['file' => $image, 'docid' => $_modx->resource.id]}" alt="">
```

Превью через pThumb (в чанках все изображения — через `site_image` с размерами под контейнер: `w` + `h` + `zc=1` для `object-fit: cover`, только `w` или `h` для `contain`; в `href` галерей — оригинал через `site_media_url`):

```fenom
<img src="{'site_image' | snippet : ['file' => $tv.hero_image, 'w' => 880, 'h' => 1100, 'zc' => 1]}" alt="">
```

`site_image` возвращает оригинал, если pThumb не установлен, URL внешний или опции не заданы. Формат вывода наследуется от исходника (WebP → WebP), опцию `f` можно переопределить.

## Настройки сайта

Все настройки сайта (контакты, бренд, подвал, формы, соцсети MIGX) можно хранить в одном скрытом ресурсе «Настройки сайта» с группами TV и читать через кэширующий сниппет `site_settings`; шаблоны продолжают использовать `{$_modx->config.key}`. Подробно — [site-settings.md](site-settings.md).

## Иконки блоков

Иконки для MIGX-блоков храните в статическом источнике `SiteIcons` (`assets/icons/ui/`), поле в MIGX делайте типом `image` с этим источником, а в description поля указывайте требования к SVG: `viewBox="0 0 24 24"`, `currentColor`/без цветов, без скриптов и растровых PNG. Вывод — только инлайном через `site_icon`. Подробно — [icons.md](icons.md).

## `site_lines`

Многострочный textarea → экранированные `<li>`:

```fenom
<ul>{'site_lines' | snippet : ['text' => $features]}</ul>
```

Подходит для MIGX-полей «что входит в тариф», «пункты шага» и т.п. Пустые строки пропускаются.

## Хлебные крошки

Отдельного сниппета в стартере нет: разметка в проектах разная. Используйте `pdoCrumbs` + tpl-чанки.

```fenom
{'!pdoCrumbs' | snippet : [
    'showLog' => 0,
    'showHome' => 1,
    'showCurrent' => 1,
    'outputSeparator' => ' / ',
    'tplWrapper' => 'tpl_crumbs',
    'tplHome' => 'tpl_crumb',
    'tpl' => 'tpl_crumb',
    'tplCurrent' => 'tpl_crumb_current'
]}
```

```fenom
<!-- tpl_crumbs -->
<div class="breadcrumbs"><div class="breadcrumbs-box">{$crumbs}</div></div>

<!-- tpl_crumb -->
<a href="{$link}" itemprop="url"><span itemprop="title">{$menutitle}</span></a>

<!-- tpl_crumb_current -->
<span itemprop="title">{$menutitle}</span>
```

При `link_tag_scheme=full` (значение стартера) `{$link}` абсолютный. Если схема другая — используйте `{$id | url}`.

## Формы FormIt

FormIt 5.x не рендерит форму сам: он обрабатывает submit и расставляет `[[!+fi.*]]`, а разметку выводит отдельный MODX-чанк.

```fenom
{'!FormIt' | snippet : [
    'hooks' => 'spam,email',
    'emailTo' => $_modx->config.form_email_to,
    'emailSubject' => $_modx->config.form_subject,
    'emailTpl' => 'tpl_email_review',
    'allowFiles' => 1,
    'validate' => 'name:required,reviews:required,agree:required',
    'successMessage' => '<p class="form__success">Спасибо! Отзыв отправлен.</p>'
]}
{$_modx->getChunk('form_review')}
```

`form_review` — обычный MODX-чанк (исключение из Fenom):

```html
<form action="[[~[[*id]]]]" method="post" class="form" enctype="multipart/form-data">
    <label>Ваше имя
        <input type="text" name="name" value="[[!+fi.name]]" required>
        [[!+fi.error.name]]
    </label>
    <label>Ваш отзыв
        <textarea name="reviews" required>[[!+fi.reviews]]</textarea>
        [[!+fi.error.reviews]]
    </label>
    <label>Файл
        <input type="file" name="file" accept=".jpg,.jpeg,.bmp,.png,.webp">
    </label>
    <label>
        <input type="checkbox" name="agree" value="1" required>
        Согласен с <a href="/privacy/">политикой конфиденциальности</a>
        [[!+fi.error.agree]]
    </label>
    <input type="text" name="spam" value="" class="visually-hidden" tabindex="-1" autocomplete="off">
    <button class="btn" type="submit">Отправить</button>
    [[!+fi.successMessage]]
</form>
```

Письмо — чанк `tpl_email_review`:

```html
<p>Имя: [[+name]]</p>
<p>Отзыв: [[+reviews]]</p>
```

`form_email_to` и `form_subject` — TV служебного ресурса «Настройки сайта» в группе «Настройки — Формы». В локальном окружении письма приходят в MailHog.

### Несколько получателей заявок

`form_email_to` в группе «Настройки — Формы» может содержать несколько email через запятую; сниппет `site_email_list` нормализует список (пробелы/`;`, невалидные адреса, дубли) и передаётся в `emailTo`:

```fenom
{set $form_email_to = 'site_email_list' | snippet : ['value' => $_modx->config.form_email_to]}
```

FormIt отправит первый адрес в `To`, остальные — в `CC`.

### Валидация, русские сообщения и маска телефона

Правила валидации и сообщения задаются свойствами FetchIt/FormIt, а не только глобальными настройками:

```fenom
{'!FetchIt' | snippet : [
    'form' => 'form_popup',
    'snippet' => 'FormIt',
    'hooks' => 'spam,email',
    'validate' => 'name:required:minLength=2:maxLength=80,phone:required:site_validate_phone,consent:required,website:blank',
    'customValidators' => 'site_validate_phone',
    'use_multibyte' => 1,
    'validationErrorMessage' => 'Проверьте правильность заполнения полей.',
    'name.vTextRequired' => 'Укажите имя.',
    'name.vTextMinLength' => 'Имя должно содержать не меньше двух символов.',
    'name.vTextMaxLength' => 'Имя должно содержать до 80 символов.',
    'phone.vTextRequired' => 'Укажите телефон.',
    'consent.vTextRequired' => 'Подтвердите согласие на обработку персональных данных.',
]}
```

- `validationErrorMessage` обязательно переопределять — иначе FormIt выведет английское «A form validation error occurred…».
- Сообщения по полям задаются ключами `field.vTextRequired`, `field.vTextMinLength`, `field.vTextMaxLength`, `field.vTextRegexp` (и т. п.) в свойствах сниппета.
- Для `minLength`/`maxLength` с кириллицей включайте `'use_multibyte' => 1`, иначе длина считается в байтах.
- **Телефон:** `site_validate_phone` (готовый сниппет стартера) требует полный российский номер: принимает `+7 (XXX) XXX-XX-XX`, `8XXXXXXXXXX`, `7XXXXXXXXXX` или 10 цифр без кода страны (нормализует к 11 цифрам с `7`); неполные номера отклоняются с сообщением «Укажите номер телефона полностью в формате +7 (XXX) XXX-XX-XX.». Подключается через `'customValidators' => 'site_validate_phone'` и `phone:required:site_validate_phone`.
- **Телефон в письме:** форматируйте через `site_format_phone`, чтобы нормализовать значение даже при отправке без JS:

```fenom
<p><strong>Телефон:</strong> {'site_format_phone' | snippet : ['value' => $_pls.phone ?: $phone]}</p>
```

- **Клиентская маска:** не переписывайте `input.value` без восстановления каретки — иначе курсор улетает в конец и нельзя удалить несколько символов подряд. Считайте количество цифр левее курсора в старом значении, форматируйте строку и ставьте курсор после того же числа цифр через `setSelectionRange`. Учитывайте автодобавление `+7` (если в старом значении нет первой `7`/`8`, к числу цифр до курсора прибавляется 1). Для пустого поля курсор ставится в конец.
- **Ошибки полей и чекбокса:** CSS должен показывать `.field__error` не только у `.field.is-invalid`, но и у `.checkbox.is-invalid`:

```css
.field__error { display: none; }
.field.is-invalid .field__error,
.checkbox.is-invalid .field__error { display: block; }

.checkbox { display: flex; align-items: flex-start; gap: 10px; }
.checkbox__content { flex: 1; display: flex; flex-direction: column; gap: 4px; }
```

В разметке чекбокса описание и `.field__error` оборачиваются в `.checkbox__content` справа от `.checkbox__box`; не ставьте `flex-wrap: wrap` на сам `.checkbox`, иначе длинный текст уедет под чекбокс.
- **Скролл формы:** для прокручиваемой области формы задавайте аккуратный тонкий скроллбар (`scrollbar-width: thin`, `scrollbar-color`, `::-webkit-scrollbar { width: 6px }`, прозрачный трек, скруглённый полупрозрачный thumb).

## `$_pls['tv.*']` в pdoResources

pdoResources передаёт TV в tpl с префиксом `tv.`. В Fenom это не `{$service_image}` и не `{$tv.service_image}`, а:

```fenom
<img src="{'site_media_url' | snippet : ['file' => $_pls['tv.service_image']]}" alt="">
```

Полный пример tpl-чанка:

```fenom
<a href="{$id | url}" class="card">
    <img src="{'site_media_url' | snippet : ['file' => $_pls['tv.service_image']]}" alt="">
    <span>{$pagetitle}</span>
</a>
```

Важно:

- `{$uri}` у pdoResources **относительный** (`uslugi/...`); на вложенной странице он даёт `/uslugi/uslugi/...`. Для ссылок используйте `{$id | url}` или `{$_modx->makeUrl($id, '', '', 'full')}`.
- `{$content}` доступен при `&includeContent=`1``.
- Для `hidemenu=1` добавьте `&showHidden=`1``.
- Если tpl — обычный MODX-чанк, а не Fenom, TV доступны как `[[+tv.имя]]`.

## Семантика `--force`

`site-bootstrap.php --force`:

| Что | Без `--force` | С `--force` |
|-----|----------------|-------------|
| Поля ресурсов (`pagetitle`, `template`, `parent`, ...) | обновляются | обновляются |
| `content` ресурсов | только если пусто | перезаписывается |
| `tv_values` | только пустые значения | перезаписываются все |
| `settings` | применяются | применяются |

`./modx-starter/tools/sync-static.sh import` использует `--no-delete`: удалённые из `assets/static/elements/` элементы остаются в БД. Удаляйте их в manager осознанно.

`./modx-starter/tools/db-restore.sh --force` — неинтерактивное восстановление дампа.

Рекомендация: в ежедневной работе запускать bootstrap без `--force`; `--force` — для повторного сидирования демо-контента.

## Частые ошибки

| Симптом | Причина / решение |
|---------|-------------------|
| `Template not found: X` | шаблон не импортирован или опечатка в `template_name`; сначала `sync-static.sh import` |
| `template_name ... (case differs)` | предупреждение: регистр имени шаблона расходится с manifest; sync нормализует имя |
| `Circular parent_alias dependency` | цикл в `parent_alias`; разорвать цепочку |
| `cannot be its own parent` | ресурс ссылается сам на себя в `parent_alias` |
| `TV not found` | TV нет в `tvs.php` или имя с опечаткой |
| MIGX пустой на сайте | значение не JSON-массив, TV не привязан к шаблону или не заполнен |
| Пустая картинка в pdoResources | использовать `$_pls['tv.имя']`, а не `{$имя}` |
| `/uslugi/uslugi/...` | относительный `{$uri}`; заменить на `{$id | url}` |
| `dl recreate` падает на `chown ... mysql.sock` | doctor предупредит; остановить контейнеры и удалить `.docker/volume/db/mysql.sock` |
| Изменения в БД не видны | очистить `core/cache/` или перезапустить bootstrap |

## SEO

Единственный источник — SEO Suite:

```fenom
{'!SeoSuiteMeta' | snippet}
```

- title/description defaults — `modx-starter/tools/bootstrap/seosuite.php`;
- для страницы поля (meta title/description, robots, canonical, OG/Twitter) — вкладка SEO Suite в ресурсе;
- sitemap — ресурс с контентом `[[!SeoSuiteSitemap]]`; bootstrap создаёт `SeoSuiteResource` для published/searchable ресурсов;
- SEO-TV (`og_*`, `seo_noindex`) и SEO-поля в настройках сайта не заводить.

## Prune

Удаление из БД того, что уже удалено из файлов, — только явно и с планом.

### Статические элементы

```bash
dl exec "php modx-starter/tools/modx-sync-static-elements.php --prune --dry-run"
dl exec "php modx-starter/tools/modx-sync-static-elements.php --prune --yes"
```

- удаляются только `static=1` элементы, чьи файлы исчезли из `assets/static/elements/`;
- печатается список «что будет удалено»;
- шаблоны, используемые ресурсами, пропускаются;
- у плагинов удаляются события;
- без `--yes` — интерактивное подтверждение (таймаут 30 секунд); `--no-delete` отключает prune.

### Ресурсы и TV из `integration.php`

```bash
dl exec "php modx-starter/tools/site-bootstrap.php --prune --dry-run"
dl exec "php modx-starter/tools/site-bootstrap.php --prune --yes"
```

- реестр управляемых элементов хранится в настройках `integration_managed_resources` и `integration_managed_tvs`;
- обычный bootstrap **добавляет** текущие элементы в реестр, поэтому удалённые из `integration.php` остаются до `--prune`;
- prune удаляет ресурсы, которые раньше были в integration, но теперь отсутствуют;
- TV-значения очищаются, если ресурс остался, а TV убран из `tv_values`;
- `site_start` и ресурсы с дочерними элементами пропускаются с предупреждением;
- первый запуск prune только создаёт реестр — удалять пока нечего.

`--dry-run` показывает план и ничего не меняет. Для неинтерактивного запуска обязателен `--yes`.

## Мини-чеклист

- [ ] `integration.php` проходит валидацию (`site-bootstrap --dry-run`);
- [ ] шаблоны импортированы до bootstrap;
- [ ] у дочерних страниц `isfolder=1`, если URL со слешем;
- [ ] ссылки из pdoResources — `{$id | url}`;
- [ ] TV в pdoResources — `$_pls['tv.*']`;
- [ ] MIGX-значения — JSON-массивы;
- [ ] формы используют MODX-чанк с `[[!+fi.*]]`;
- [ ] `verify.sh` — PASSED.
