# my-modx-starter

Стартовый набор для быстрого развёртывания проектов на MODX Revolution 3: Deploy Local + Docker, Advanced-сборка, переименованные служебные каталоги, Fenom, ClientConfig, static elements, robots/sitemap и источник файлов на ресурс.

## Требования

- `bash`, `git`, `docker`, `dl`;
- `curl` и `unzip` — для первой загрузки MODX;
- Windows — WSL2 или Git Bash.

## Быстрый старт

> Этап 8: стартер готов — установка, extras, bootstrap, ClientConfig, ресурсы, static elements, TV, post-install, `verify` и проверенные паттерны Fenom/ClientConfig/SEO.

Новый проект из папки стартера:

```bash
./tools/new-project.sh ../my-project --layout <path|git-url>
```

Вручную:

```bash
cp .env.example .env
./tools/doctor.sh
./start-local.sh
```

Сайт и manager будут доступны по адресам из `./start-local.sh`; локальные доступы по умолчанию — `admin` / `admin123` (только для local).

Пошаговое руководство — [`docs/quickstart.md`](docs/quickstart.md).

## Документация

- [`docs/README.md`](docs/README.md) — индекс и порядок чтения;
- [`AGENTS.md`](AGENTS.md) — короткий указатель для ИИ;
- [`docs/decisions/tz.md`](docs/decisions/tz.md) — полное ТЗ.

## Статус

Стартер готов: `start-local.sh` поднимает проект (MODX, extras, bootstrap, ClientConfig, ресурсы, static elements, TV, post-install), `tools/verify.sh` проверяет окружение, конфиги, БД и HTTP. Этап 8 (перенос проверенных паттернов) выполнен.
