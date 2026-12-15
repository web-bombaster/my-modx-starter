# Иконки блоков: выбор из набора (SiteIcons + MIGX)

Для MIGX-блоков с иконками (например, «Ценности», «Условия», «Для каких событий») иконка — это статический SVG-файл из общего набора, а не текстовый ключ из захардкоженного списка в сниппете.

## Состав подхода

1. **Папка набора** — `assets/icons/ui/` с SVG-файлами (`dumbbell.svg`, `flag.svg`, `heart.svg` и т. д.). Коммитится вместе с `assets/`; в папке `.htaccess` запрещает исполнение PHP.
2. **Медиа-источник `SiteIcons`** в `modx-starter/tools/bootstrap/media-sources.php`:
   - класс `modFileMediaSource`, `basePath` и `baseUrl` = `assets/icons/ui/`;
   - свойство `allowedFileTypes=svg` — через медиабраузер можно загружать только SVG;
   - создаётся автоматически при bootstrap.
3. **MIGX-поле `icon`**:
   - тип `image`, чтобы в форме item открывался медиабраузер источника с сеткой превью (MODX показывает SVG без растеризации) и загрузкой файлов;
   - у MIGX-TV источник `SiteIcons`, а не `resource_media_source_name`:
     ```php
     $iconDescription = 'SVG-иконка из набора SiteIcons (assets/icons/ui/): viewBox="0 0 24 24", цвет через currentColor (или без цветов), без скриптов и растровых PNG. Цвет задаёт шаблон сайта. Новые SVG можно загрузить через медиабраузер источника.';

     'items' => $migx('Элементы', ['About'], 'Блок', [
         ['field' => 'icon', 'caption' => 'Иконка', 'type' => 'image', 'description' => $iconDescription],
         ['title', 'Заголовок'],
         ['descr', 'Описание', 'textarea'],
     ], [['icon', 'Иконка'], ['title', 'Заголовок']], 'SiteIcons'),
     ```
   - требования к иконке обязательно писать в `description` поля, чтобы редактор понимал, какие файлы подходят;
   - для TV с источником `SiteIcons` предупреждение «сохраните ресурс…» не выводится.
4. **Сниппет `site_icon`** (`snippets/site/site_icon.snippet.php`) — выводит SVG **инлайном**:
   - принимает имя файла (`dumbbell.svg`), путь или старый ключ без расширения (`dumbbell`);
   - читает только `.svg` внутри `assets/icons/ui/` (проверяет `realpath`), иначе возвращает пустую строку;
   - вырезает `<script>`, `on*`, `style`, внешние `href`, фиксированные цвета — оставляет `currentColor`/`none`, чтобы цвет задавал CSS блока;
   - инлайн обязателен: `<img src="...svg">` не наследует `color: currentColor` (`.event-card__icon svg`, `.condition__icon svg` и др.).
5. **Чанк**:
   ```fenom
   <div class="event-card__icon">{'site_icon' | snippet : ['name' => $icon]}</div>
   ```

## Требования к SVG для description поля

- формат SVG (не PNG/JPG/WebP);
- `viewBox="0 0 24 24"`;
- цвета через `currentColor` или без цветов — цвет задаёт шаблон сайта;
- без `<script>`, обработчиков событий и внешних ссылок.

## Как добавить новую иконку

- в менеджере: открыть item MIGX → поле «Иконка» → медиабраузер источника `SiteIcons` → загрузить SVG → выбрать;
- или положить файл в `assets/icons/ui/` и обновить страницу.

Значение TV хранится как имя файла (`icon.svg`); `site_icon` нормализует старые ключи без расширения.

## Bootstrap и источник TV

В MODX 3.2 связь TV → медиа-источник хранится в `media_sources_elements` (составной PK: `source`, `object_class`, `object`, `context_key`). При смене источника у существующей TV `starter_apply_tvs()` удаляет строки со старым `source` по контекстам (кроме `mgr`) и создаёт строку с новым; без этого MIGX `getSource($context, false)` возвращает старый источник или `null` и поле падает на Filesystem.
