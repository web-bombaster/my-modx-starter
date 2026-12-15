# ClientConfig

Единое место клиентских данных.

## Группы

- **Контакты:** телефоны, email, адрес, график, соцсети.
- **Шаблон:** бренд, логотип, CTA, юридический текст.

SEO-настроек здесь нет: единственный источник — SEO Suite (`modx-starter/tools/bootstrap/seosuite.php` и вкладка SEO Suite в ресурсе).

Группа «Формы» и другие добавляются после анализа макета, если нужны.

Точный список ключей (особенно группы «Шаблон» и соцсетей) утверждается в ТЗ на интеграцию после анализа макета; ключи в примерах ниже — ориентир, а не гарантированный набор bootstrap.

## Использование

```fenom
<a href="{$_modx->config.contact_phone_link}">{$_modx->config.contact_phone}</a>
<img src="{$_modx->config.brand_logo}" alt="{$_modx->config.brand_name}">
```

```php
$phone = $modx->getOption('contact_phone');
```

## Правила

- не хранить пароли/API-ключи;
- не дублировать контакты в TV/чанках; в MIGX хранить ключ площадки, а URL подставлять из ClientConfig;
- `xtype` — `textfield`, не `text`; `image`/`file` — пути относительно basePath media source (`assets/images/logo.svg` для Filesystem с basePath = корень проекта), не `/assets/...`;
- `image`/`file` получают `source` = `default_media_source`; ClientConfig сам префиксует URL;
- заполнять и `value`, и `default`; группу обновлять всегда, чтобы переносить настройку между вкладками;
- `checkbox` хранит строкой `1`/`0`; проверять явным списком истин;
- значение менять только если новое/пустое/`--force`;
- после bootstrap очищать кэш ClientConfig:

```php
$modx->cacheManager->delete('clientconfig', [xPDO::OPT_CACHE_KEY => 'system_settings']);
$modx->cacheManager->refresh();
```

## Альтернатива: служебный ресурс настроек

Если нужен один ресурс для всех настроек (включая MIGX-таблицы вроде соцсетей), используйте схему из [site-settings.md](site-settings.md): TV-группы в скрытом ресурсе + кэширующий сниппет `site_settings` (по производительности сопоставимо с ClientConfig). Не дублируйте ключи между ClientConfig и TV.
