# Настройки сайта: служебный ресурс + кэширующий сниппет

Единое место для клиентских настроек сайта (контакты, бренд, подвал, формы, соцсети). Плоские поля и MIGX-таблицы редактируются в одном скрытом ресурсе «Настройки сайта», а шаблоны читают их через кэширующий слой `site_settings`.

## Состав

1. **Служебный ресурс** (например, alias `site-settings`, шаблон `Settings`):
   - `published=0`, `hidemenu=1`, `searchable=0`, `cacheable=0` — снаружи недоступен, но редактируется в manager;
   - id сохраняется в системной настройке `site_settings_page_id` через `resource_ids` в `integration.php`;
   - шаблон `Settings` (`assets/static/elements/templates/settings.template.tpl`) — служебный, без вывода на фронте.
2. **TV-поля** в `modx-starter/tools/bootstrap/tvs.php`, шаблон `Settings`, категории по группам:
   - `Настройки: Контакты`, `Настройки: Шаблон`, `Настройки: Формы`, `Настройки: Соцсети`.
   - Имена TV совпадают с прежними ключами ClientConfig (`contact_phone`, `brand_name`, `form_email_to` и т. д.) — шаблоны продолжают использовать `{$_modx->config.key}`.
   - Для MIGX-списка соцсетей поле `icon` имеет тип `image` с источником `SiteIcons` (требования к SVG — в `description`, см. [icons.md](icons.md)); строки `title` (aria-label) и `url`; порядок вывода задаётся порядком строк в MIGX (drag-and-drop в таблице).
3. **Сниппет `site_settings`** (`assets/static/elements/snippets/site/site_settings.snippet.php`) — слой доступа с кэшем:
   - `{'!site_settings' | snippet}` — загружает кэш и раскладывает плоские настройки в `$modx->config` и плейсхолдеры `+`; вызывается плагином до рендера (см. п. 4);
   - `{'!site_settings' | snippet : ['return' => 'socials']}` — массив строк MIGX `socials`;
   - `['return' => 'array']` — все плоские настройки; `['return' => 'key', 'key' => 'brand_name']` — одно значение;
   - кэш: `cache_key = site_settings`, item `data`, lifetime 0; в кэше лежит готовый массив `options` + `socials` (без `getResource`/`getImageList` в каждом чанке).
4. **Плагин `site_settings_init`** (`OnWebPageInit`) вызывает `site_settings` до начала рендера страницы. Это важно: `pdoTools`/Fenom создаёт объект `App`, копируя `$modx->config` в `$_modx` при старте обработки чанка/шаблона; `setOption` из чанка `head` уже не попадёт в `$_modx->config.*`. На `OnWebPageInit` опции успевают примениться, и все шаблоны/чанки видят `{$_modx->config.key}` как раньше.
5. **Плагин `site_settings_cache`** (`OnDocFormSave`, `OnSiteRefresh`) сбрасывает кэш `site_settings` при сохранении служебного ресурса, а также кэш `resource`, чтобы обновились закешированные страницы; событие определяется по наличию `$scriptProperties['resource']` (устойчиво к вложенному `pdoToolsOnFenomInit` в CLI).
6. **ClientConfig**: при переходе на этот подход `tools/bootstrap/clientconfig.php` возвращает `[]`, старые строки `clientconfig_*` удаляются из БД; экстра ClientConfig может остаться установленной, но не используется. Не держите одни и те же настройки одновременно в ClientConfig и в TV.

## Производительность

- ClientConfig после прогрева кэша читается из `system_settings/clientconfig` без SQL — раскладывается в `$modx->config` на `OnMODXInit`/`OnHandleRequest`.
- Прямое чтение TV (`getResource`/`getImageList`) в каждом чанке — это запросы к БД на каждое обращение; для сквозных блоков (topbar, footer, mobile menu, contacts) это плохо.
- Сниппет `site_settings` делает один cache-hit на страницу (чтение файла кэша) и отдаёт готовый массив; по скорости сопоставим с ClientConfig. При изменении настроек кэш сбрасывается плагином, так что данные всегда актуальны.

## Как добавить настройку

1. Добавить TV в `modx-starter/tools/bootstrap/tvs.php` с `$settingsTemplates = ['Settings']` и категорией `Настройки: ...`.
2. Добавить значение по умолчанию в `integration.php` (`tv_values['site-settings']`) или заполнить в manager.
3. В шаблоне/чанке использовать `{$_modx->config.new_key}` (плагин `site_settings_init` подхватит поле автоматически).

Для MIGX-списков (как соцсети) выводить через `['return' => 'socials']` в чанке и `site_icon` для иконок; при необходимости добавить аналогичный режим в `site_settings` или отдельный сниппет.

## Соцсети (пример MIGX)

TV `socials` (MIGX, источник `SiteIcons`): поля `icon` (`image`, описание с требованиями к SVG), `title` (aria-label), `url`. Иконки соцсетей хранятся в `assets/icons/ui/` (`vk.svg`, `ok.svg`, `rutube.svg`, `max.svg`).

```fenom
{set $socials = '!site_settings' | snippet : ['return' => 'socials']}
{if $socials}
<div class="socials">
    {foreach $socials as $social}
        {if $social.url}
            <a href="{$social.url | escape}" aria-label="{$social.title | escape}" target="_blank" rel="noopener noreferrer">
                {'site_icon' | snippet : ['name' => $social.icon, 'class' => 'socials__icon']}
            </a>
        {/if}
    {/foreach}
</div>
{/if}
```

Порядок строк в MIGX = порядок вывода в блоках; добавить/удалить/поменять соцсеть можно без правки кода и без отдельных полей ClientConfig.
