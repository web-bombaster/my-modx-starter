# my-modx-starter

Стартовый набор для быстрого развёртывания проектов на MODX Revolution 3: Deploy Local + Docker, Advanced-сборка, переименованные служебные каталоги, Fenom, ClientConfig, static elements, robots/sitemap и источник файлов на ресурс.

## Требования

- `bash`, `git`, `docker`, `dl`;
- `curl` и `unzip` — для первой загрузки MODX;
- Windows — WSL2 или Git Bash.

## Быстрый старт

> Этап 4: установка MODX, extras, настройки, Fenom, media source, content types, ClientConfig и ресурсы реализованы; TV, static elements и полноценный `verify` — следующие этапы.

```bash
cp .env.example .env
./start-local.sh
```

Сайт и manager будут доступны по адресам из `./start-local.sh`; локальные доступы по умолчанию — `admin` / `admin123` (только для local).

Пошаговое руководство — [`docs/quickstart.md`](docs/quickstart.md).

## Документация

- [`docs/README.md`](docs/README.md) — индекс и порядок чтения;
- [`AGENTS.md`](AGENTS.md) — короткий указатель для ИИ;
- [`docs/decisions/tz.md`](docs/decisions/tz.md) — полное ТЗ.

## Статус

Этап 4 — установка MODX, extras и bootstrap: `start-local.sh` ставит MODX, transport.zip из `packages/`, применяет настройки, Fenom, media source, content types, ClientConfig и ресурсы `robots`/`sitemap`/`privacy`. TV, static elements и полноценный `verify` — следующие этапы.
