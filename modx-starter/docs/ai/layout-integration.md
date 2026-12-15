# Интеграция вёрстки: промпт для ИИ

```text
Это my-modx-starter: MODX 3 + Deploy Local + Fenom + служебный ресурс настроек `site_settings`.

Прочитай и следуй:
1. AGENTS.md
2. modx-starter/docs/agents.md
3. modx-starter/docs/packages.md
4. modx-starter/docs/static-elements.md
5. modx-starter/docs/fenom.md
6. modx-starter/docs/media-sources.md
7. modx-starter/docs/seo.md
8. modx-starter/docs/site-settings.md
9. .cursor/rules/
10. modx-starter/docs/integration-recipes.md

Задача: интегрировать вёрстку из verstka/ в сайт.

Этап A. Анализ и ТЗ (код не писать):
- аудит по чек-листу из modx-starter/docs/decisions/tz.md §20.3;
- заполнить modx-starter/docs/ai/integration-tz-template.md → modx-starter/docs/tz-integration.md;
- для каждого поля указать источник: TV настроек сайта / TV / MIGX / ресурс / настройка / статика;
- открытые вопросы — в «Решения»;
- статус draft; ждать approved.

Этап B. Реализация (только после approved):
- ассеты — `./modx-starter/tools/import-layout.sh` (карта CSS/JS/изображений, Swiper);
- шаблоны и чанки — assets/static/elements/, Fenom;
- имена полей/чанков/ключей — строго из ТЗ;
- меню — по ТЗ; формы — FormIt/FetchIt;
- повторяемые блоки — MIGX + getImageList;
- контакты/соцсети/логотип — служебный ресурс «Настройки сайта» (TV-группы + `site_settings`), см. `modx-starter/docs/site-settings.md`; SEO — только SEO Suite;
- поля и ресурсы — bootstrap-скриптами;
- контент и TV — `modx-starter/tools/bootstrap/integration.php` (`resources`, `tv_values`, `settings`, `resource_ids`); TV по умолчанию заполняются только если пусты, `--force` перезаписывает; пример — `modx-starter/tools/bootstrap/integration.example.php`, валидация выполняется до применения;
- после правок: ./modx-starter/tools/sync-static.sh import, bootstrap, ./modx-starter/tools/verify.sh.

Отклонение от ТЗ — новая версия ТЗ и повторное утверждение.
```
