# Fenom

Fenom входит в pdoTools 3; отдельный пакет не нужен.

## Активация

```text
pdotools_fenom_parser=1
pdotools_fenom_default=1
pdotools_fenom_modx=0
pdotools_fenom_php=0
pdotools_fenom_cache=1 (prod) / 0 (local)
pdotools_fenom_save_on_errors=0 (prod) / 1 (local)
pdotools_fenom_options={"auto_escape":false}
```

## Синтаксис

```fenom
{set $tv = $_modx->getResource($_modx->resource.id, ['includeTVs' => 'hero_title,hero_text'])}
<h1>{$tv.hero_title ?: $_modx->resource.pagetitle}</h1>
<a href="{$_modx->config.contact_phone_link}">{$_modx->config.contact_phone}</a>
{include 'header'}
{'!pdoMenu' | snippet : ['parents' => $_modx->config.menu_parent, 'tpl' => 'menu_row']}
```

## Правила

1. Только Fenom, кроме чанка формы.
2. Настройки сайта / системные настройки — `{$_modx->config.key}`.
3. TV — через `getResource(..., ['includeTVs' => '...'])`: TV не попадают в объект ресурса автоматически.
4. `!` перед сниппетом — без кэша; динамику (`pdoMenu`, `getImageList`, `pdoResources`) вызывать с `!`, статичные ассеты — без.
5. Вывод сниппета **не переразбирается** Fenom: JSON/`<script>` можно отдавать из сниппета как есть.
6. `{php}` запрещён; логика — в сниппетах. В шаблонах доступен только `$_modx`, не `$modx`.
7. `auto_escape=false` — экранировать пользовательские данные вручную в PHP (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
8. JS/CSS держать внешними файлами; inline с `{}` — через `{ignore}` или некешируемый сниппет.
9. `{ignore}...{/ignore}` — для inline-JS/CSS.
10. Ссылки из `pdoResources`: `{$uri}` — **относительный** URI (`uslugi/...`). Использовать `{$id | url}` или `$_modx->makeUrl($id, '', '', 'full')`, иначе на вложенной странице путь дублируется (`/uslugi/uslugi/...`). `{$link}` из `pdoMenu` уже абсолютный.

## Сниппеты-утилиты

### `site_media_url`

URL файла/картинки из TV. Абсолютные и корневые пути возвращаются как есть; голое имя файла собирается с папкой текущего ресурса (`ResourceMediaPath`). Для MIGX можно передать `docid`.

```fenom
<img src="{'site_media_url' | snippet : ['file' => $tv.hero_image]}">
{'site_media_url' | snippet : ['file' => $row.image, 'docid' => $_modx->resource.id]}
```

### `site_image`

URL файла/картинки с ресайзом/кропом через pThumb и fallback на оригинал. В чанках изображения выводите только через него, с размерами под контейнер вёрстки:

```fenom
{* object-fit: cover — кроп под контейнер (обычно 2x от отображаемого размера) *}
<img src="{'site_image' | snippet : ['file' => $tv.hero_image, 'w' => 880, 'h' => 1100, 'zc' => 1]}" alt="">
```

```fenom
{* object-fit: contain — только одна сторона, без искажения пропорций *}
<img src="{'site_image' | snippet : ['file' => $image, 'h' => 340]}" alt="">
```

- размеры берите из CSS-контейнера картинки (высота/ширина или `aspect-ratio`), с запасом 2x для retina;
- для `object-fit: cover` — `w` + `h` + `zc=1`; для `object-fit: contain` — только `w` или только `h` (одновременно `w` и `h` без `zc=1` искажают пропорции);
- в галереях/лайтбоксах ссылку `href` оставляйте на оригинал через `site_media_url`, а превью в `<img>` — через `site_image`.

Опции: `w`, `h`, `zc`, `q`, `f`, `bg`, `far`, `iar`, `dpi`. Формат вывода по умолчанию берётся из расширения исходника (`webp`/`png`/`gif`, остальные — `jpeg`). Без опций или без pThumb возвращает обычный URL из `site_media_url`.

### `site_lines`

Многострочное значение textarea → `<li>`: режет по переводам строк, убирает пустые строки и экранирует.

```fenom
<ul>{'site_lines' | snippet : ['text' => $features]}</ul>
```

## Хлебные крошки

Используйте `pdoCrumbs` с tpl-чанками: разметка в разных проектах разная.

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

Чанки:

```fenom
<!-- tpl_crumbs -->
<div class="breadcrumbs"><div class="breadcrumbs-box">{$crumbs}</div></div>

<!-- tpl_crumb -->
<a href="{$link}" itemprop="url"><span itemprop="title">{$menutitle}</span></a>

<!-- tpl_crumb_current -->
<span itemprop="title">{$menutitle}</span>
```

`pdoCrumbs` отдаёт `{$link}`; при `link_tag_scheme=full` (значение стартера) он абсолютный. Если схема другая — используйте `{$id | url}`.

## Исключение FormIt

Разметка формы — `[[!+fi.field]]` / `[[!+fi.error.field]]`; emailTpl — обычные Fenom-переменные.
