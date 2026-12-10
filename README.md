# my-modx-starter

Стартовый набор для быстрого развёртывания проектов на MODX Revolution 3: Deploy Local + Docker, Advanced-сборка, переименованные служебные каталоги, Fenom, ClientConfig, static elements, robots/sitemap и источник файлов на ресурс.

## Требования

- `bash`, `git`, `docker`, `dl`;
- `curl` и `unzip` — для первой загрузки MODX;
- Windows — WSL2 или Git Bash.

## Быстрый старт

> Этап 2: установка MODX уже реализована (`fetch-modx.sh` → `first-run.sh`); extras, static elements, bootstrap и полноценный `verify` — следующие этапы.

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

Этап 2 — установка MODX: `start-local.sh` скачивает advanced-раскладку, ставит MODX и выполняет базовые проверки. Extras, static elements, bootstrap и полноценный `verify` — следующие этапы.
