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

## Email отправителя писем сайта (From)

Для писем с форм нужен отдельный адрес отправителя, не привязанный к `emailsender` (почте администратора):

1. В `tvs.php` в группе настроек «Настройки — Формы» (шаблон `Settings`) добавить TV `form_email_from`:

```php
'form_email_from' => [
    'type' => 'text',
    'caption' => 'Email отправителя писем сайта',
    'description' => 'Адрес в заголовке From для исходящих писем с сайта. По умолчанию генерируется info@<домен сайта> (например, info@example.com). Можно указать кириллический домен (info@медведи.рф) — при отправке он будет преобразован в punycode.',
    'category' => 'Настройки — Формы',
    'templates' => $settingsTemplates,
],
```

2. Значение по умолчанию генерируется в `integration.php` от домена сайта: `site_url` → host, для кириллицы — `idn_to_ascii()` (например, `info@example.com` или `info@xn--...`). Если поле пустое или некорректное, сниппет `site_email_from` так же сгенерирует `info@<домен сайта>` как fallback.

```php
$settingsDomain = '';
if (isset($modx) && is_object($modx)) {
    $settingsDomain = (string)parse_url((string)$modx->getOption('site_url', null, ''), PHP_URL_HOST);
}
if ($settingsDomain === '') {
    $settingsDomain = trim((string)starter_env('HTTP_HOST', ''));
}
if ($settingsDomain !== '' && function_exists('idn_to_ascii')) {
    $settingsDomain = idn_to_ascii($settingsDomain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: $settingsDomain;
}
$defaultFromEmail = $settingsDomain !== '' ? 'info@' . $settingsDomain : '';
```

3. Вывод в форме через сниппет `site_email_from` (он же нормализует домен в punycode и валидирует адрес), передавать в `emailFrom` FetchIt/FormIt:

```fenom
{set $form_email_from = 'site_email_from' | snippet}
{'!FetchIt' | snippet : [
    'form' => 'form_popup',
    'snippet' => 'FormIt',
    'hooks' => 'spam,email',
    'emailTo' => $form_email_to,
    'emailFrom' => $form_email_from,
    'emailSubject' => $_modx->config.form_subject,
    'emailTpl' => 'tpl_email_request',
    'validate' => 'name:required,phone:required,consent:required,website:blank',
]}
```

- FormIt по умолчанию берёт `From` из поля формы `email` или `emailsender`; поэтому `emailFrom` нужно передавать явно.
- `emailFromName` по умолчанию берётся из `site_name`; при необходимости передать `'emailFromName' => $_modx->config.brand_name`.
- Если в форме есть поле посетителя `email`, FormIt автоматически ставит его в `Reply-To`; если такого поля нет — `Reply-To` совпадает с `emailFrom`.

Примечание: для кириллического домена в формате почты при отправке используется punycode-форма (`info@xn--...`), так как не все почтовые серверы принимают Unicode в заголовках; в настройке можно хранить привычный `info@медведи.рф`.

