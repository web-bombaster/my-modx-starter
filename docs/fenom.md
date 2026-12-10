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
3. TV — через `getResource(..., ['includeTVs' => '...'])`.
4. `!` перед сниппетом — без кэша.
5. `{php}` запрещён; логика — в сниппетах.
6. `auto_escape=false` — экранировать вручную в PHP.
7. `{ignore}...{/ignore}` — для inline-JS/CSS.

## Исключение FormIt

Разметка формы — `[[!+fi.field]]` / `[[!+fi.error.field]]`; emailTpl — обычные Fenom-переменные.
