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
2. ClientConfig/настройки — `{$_modx->config.key}`.
3. TV — через `getResource(..., ['includeTVs' => '...'])`: TV не попадают в объект ресурса автоматически.
4. `!` перед сниппетом — без кэша; динамику (`pdoMenu`, `getImageList`, `pdoResources`) вызывать с `!`, статичные ассеты — без.
5. Вывод сниппета **не переразбирается** Fenom: JSON/`<script>` можно отдавать из сниппета как есть.
6. `{php}` запрещён; логика — в сниппетах. В шаблонах доступен только `$_modx`, не `$modx`.
7. `auto_escape=false` — экранировать пользовательские данные вручную в PHP (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
8. JS/CSS держать внешними файлами; inline с `{}` — через `{ignore}` или некешируемый сниппет.
9. `{ignore}...{/ignore}` — для inline-JS/CSS.
10. Ссылки из `pdoResources`: `{$uri}` — **относительный** URI (`uslugi/...`). Использовать `{$id | url}` или `$_modx->makeUrl($id, '', '', 'full')`, иначе на вложенной странице путь дублируется (`/uslugi/uslugi/...`). `{$link}` из `pdoMenu` уже абсолютный.

## Исключение FormIt

Разметка формы — `[[!+fi.field]]` / `[[!+fi.error.field]]`; emailTpl — обычные Fenom-переменные.
