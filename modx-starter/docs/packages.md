# Пакеты

Политика: последние версии, совместимые с MODX 3, проверенные на стенде. Фактические transport.zip лежат в `modx-starter/packages/`; версии ниже соответствуют им.

| Пакет | Версия | Зачем |
|-------|--------|-------|
| pdoTools | 3.1.0-pl | pdoMenu, pdoResources, pdoPage, Fenom |
| FormIt | 5.2.4-pl | Формы |
| FetchIt | 4.0.0-pl | AJAX-формы |
| MIGX | 3.0.2-beta1 | Повторяемые блоки, `migxResourceMediaPath` |
| Ace | 1.9.14-pl | Редактор кода |
| TinyMCE RTE | 3.1.6-pl | RTE |
| pThumb | 2.3.3-pl | Превью |
| Translit | 1.0.0-beta | Алиасы |
| ClientConfig | 2.5.0-pl | Настройки клиента |
| Collections | 4.1.1-pl | Коллекции |
| SEO Suite | 3.2.3-pl | SeoSuiteMeta, SeoSuiteSitemap, SEO-вкладка ресурса |
| SimpleSearch | 3.1.0-pl | Поиск |
| BackupMODX | 3.1.3-pl | Бэкапы |

MIGX должен содержать `migxResourceMediaPath` (namespace `migx`); проверить на MODX 3.2.4.

SEO Suite — единственный источник SEO: базовые шаблоны используют `SeoSuiteMeta` и `SeoSuiteSitemap`; отдельные SEO-TV/поля настроек сайта не дублируют его.

Запрещены: pdoTools 2, FormIt 4, phpThumbOf, AjaxForm, Collections 3, SimpleSearch 2.

## Обновление transport.zip

1. Проверить, что новая версия совместима с MODX 3 и не является мажорным несовместимым апдейтом.
2. Положить новый zip в `modx-starter/packages/`, удалить старый.
3. Прогнать `modx-starter/tools/install-extras.php` на чистом стенде или reinstall в manager.
4. Прогнать регресс: меню, формы, MIGX, Fenom, sitemap.
5. Зафиксировать фактические версии в таблице выше и не коммитить распакованные `core/packages/<signature>/`.
