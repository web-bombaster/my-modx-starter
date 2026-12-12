# Static elements

Путь: `assets/static/elements/`.

```text
templates/
chunks/layout|menu|blocks|forms|tpl|common
snippets/site/
plugins/
manifest.json
```

## Категории

| Папка | category |
|-------|----------|
| templates | Шаблоны |
| chunks/layout | Каркас |
| chunks/menu | Меню |
| chunks/blocks | Блоки |
| chunks/forms | Формы |
| chunks/tpl | tpl |
| chunks/common | Общие |
| snippets/site | Сайт |
| plugins | Плагины |

## Именование

`name.chunk.tpl`, `name.snippet.php`, `name.template.tpl`, `name.plugin.php`; lowercase snake_case.

## Sync

```bash
./modx-starter/tools/sync-static.sh import
./modx-starter/tools/sync-static.sh export
```

Sync импортирует templates, chunks, snippets и plugins; события плагинов — из `manifest.json` (`events`). Имена шаблонов сопоставляются без учёта регистра и подчёркиваний (`PortfolioItem` ↔ `portfolio_item`), поэтому sync переименовывает существующий шаблон, а не создаёт дубль. `verify.sh` проверяет синтаксис PHP и `manifest.json` (дубли имён, категории, события плагинов).

Удаление из БД элементов, файлы которых удалены из `assets/static/elements/`, — только явно: `--prune` (план + подтверждение; `--yes` для неинтерактивного запуска). Шаблоны, используемые ресурсами, пропускаются.

## Правила

- не смешивать Fenom и MODX-теги (кроме формы);
- элементы extras в static не кладём;
- TV — только bootstrap;
- `assets/static/.htaccess` закрывает исходники от HTTP.
