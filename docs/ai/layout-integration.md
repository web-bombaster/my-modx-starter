# Интеграция вёрстки: промпт для ИИ

```text
Это my-modx-starter: MODX 3 + Deploy Local + Fenom + ClientConfig.

Прочитай и следуй:
1. AGENTS.md
2. docs/agents.md
3. docs/packages.md
4. docs/static-elements.md
5. docs/fenom.md
6. docs/clientconfig.md
7. docs/media-sources.md
8. docs/seo.md
9. .cursor/rules/
10. docs/integration-recipes.md

Задача: интегрировать вёрстку из verstka/ в сайт.

Этап A. Анализ и ТЗ (код не писать):
- аудит по чек-листу из docs/decisions/tz.md §20.3;
- заполнить docs/ai/integration-tz-template.md → docs/tz-integration.md;
- для каждого поля указать источник: ClientConfig / TV / MIGX / ресурс / настройка / статика;
- открытые вопросы — в «Решения»;
- статус draft; ждать approved.

Этап B. Реализация (только после approved):
- ассеты — `./tools/import-layout.sh` (карта CSS/JS/изображений, Swiper);
- шаблоны и чанки — assets/static/elements/, Fenom;
- имена полей/чанков/ключей — строго из ТЗ;
- меню — по ТЗ; формы — FormIt/FetchIt;
- повторяемые блоки — MIGX + getImageList;
- контакты/соцсети/логотип — ClientConfig; SEO — только SEO Suite;
- поля и ресурсы — bootstrap-скриптами;
- контент и TV — `tools/bootstrap/integration.php` (`resources`, `tv_values`, `settings`, `resource_ids`); TV по умолчанию заполняются только если пусты, `--force` перезаписывает; пример — `tools/bootstrap/integration.example.php`, валидация выполняется до применения;
- после правок: ./tools/sync-static.sh import, bootstrap, ./tools/verify.sh.

Отклонение от ТЗ — новая версия ТЗ и повторное утверждение.
```
