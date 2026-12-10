# AGENTS.md

Короткий указатель для ИИ. Полные правила — `docs/agents.md`, ТЗ — `docs/decisions/tz.md`.

- Стек: MODX Revolution 3.x, Deploy Local (`dl`), Docker, Fenom, ClientConfig, static elements.
- Источник правды: `assets/static/elements/`, `tools/bootstrap/`, `packages/`, `assets/`.
- Шаблоны и чанки — Fenom; исключение — чанк формы FormIt (`[[!+fi.*]]`).
- Клиентские данные — только ClientConfig; не дублировать в TV и чанках.
- Файлы ресурса — источник `ResourceMediaPath`; TV получают его по имени, путь — из `resource_media_*`.
- TV и поля создаются bootstrap-скриптами, а не руками в manager.
- Перед интеграцией вёрстки нужно утверждённое ТЗ (`docs/tz-integration.md`, статус `approved`).
- Не коммитить `.env`, `core/config/*.inc.php`, `core/cache/`, `setup/`, дампы.
- После изменений: `./tools/sync-static.sh import`, bootstrap, `./tools/verify.sh`.
- Подробности и чек-лист — `docs/agents.md`.
