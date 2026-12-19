# AGENTS.md

Короткий указатель для ИИ. Полные правила — `modx-starter/docs/agents.md`, ТЗ — `modx-starter/docs/decisions/tz.md`.

- Стек: MODX Revolution 3.x, Deploy Local (`dl`), Docker, Fenom, static elements.
- Служебные файлы стартера изолированы в `modx-starter/`; runtime — в корне проекта.
- Источник правды: `assets/static/elements/`, `modx-starter/tools/bootstrap/`, `modx-starter/packages/`, `assets/`.
- Шаблоны и чанки — Fenom; исключение — чанк формы FormIt (`[[!+fi.*]]`).
- Настройки сайта — служебный ресурс «Настройки сайта» (TV-группы) + кэширующий `site_settings`; соцсети — MIGX + `site_icon` (`modx-starter/docs/site-settings.md`).
- Файлы ресурса — источник `ResourceMediaPath`; TV получают его по имени, путь — из `resource_media_*`.
- Иконки блоков — SVG в `assets/icons/ui/`, источник `SiteIcons`, MIGX-поле `image` с требованиями в description, вывод инлайном через `site_icon` (`modx-starter/docs/icons.md`).
- Валидация форм — русские сообщения, имя 2–80, полный телефон (`site_validate_phone`/`site_format_phone`), маска с сохранением каретки (`modx-starter/docs/integration-recipes.md`, `.cursor/rules/forms.mdc`).
- Изображения в чанках — `site_image` (pThumb) с размерами под контейнер: `zc=1` + `w`/`h` для cover, одна сторона для contain; в `href` галерей — оригинал.
- TV и поля создаются bootstrap-скриптами, а не руками в manager.
- Перед интеграцией вёрстки нужно утверждённое ТЗ (`modx-starter/docs/tz-integration.md`, статус `approved`).
- Не коммитить `.env`, `core/config/*.inc.php`, `core/cache/`, `setup/`, дампы.
- Коммиты и push — сразу в `main` (без создания отдельных веток, если пользователь явно не попросил ветку).
- После изменений: `./modx-starter/tools/sync-static.sh import`, bootstrap, `./modx-starter/tools/verify.sh`.
- Подробности и чек-лист — `modx-starter/docs/agents.md`.
