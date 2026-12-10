# ClientConfig

Единое место клиентских данных.

## Группы

- **Контакты:** телефоны, email, адрес, график, соцсети.
- **SEO:** суффикс title, description по умолчанию, OG, подтверждения, глобальный noindex.
- **Шаблон:** бренд, логотип, theme-color, CTA, юридический текст.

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
- не дублировать контакты в TV/чанках;
- `xtype` — `textfield`, не `text`; `image`/`file` — пути относительно media source (`images/logo.svg`), не `/assets/...`;
- `image`/`file` получают `source` = `default_media_source`; ClientConfig сам префиксует URL;
- значение менять только если новое/пустое/`--force`;
- после bootstrap очищать кэш ClientConfig.
