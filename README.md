## Технологический стек

- **Фреймворк:** Yii2 (PHP 8.2)
- **Веб-сервер:** Nginx
- **База данных:** PostgreSQL 16
- **Контейнеризация:** Docker Compose

## Запуск проекта

### Предварительные требования

- Docker и Docker Compose установлены

### Запуск

```bash
docker-compose up -d --build
```

После запуска:

- API доступен по адресу: `http://localhost` (порт 80)
- PostgreSQL доступен на `localhost:5432`
- Миграции применяются автоматически при старте контейнера

### Остановка

```bash
docker-compose down
```

Для полной очистки (с удалением данных БД):

```bash
docker-compose down -v
```

## Параметры подключения к БД

| Host | localhost |
| Port | 5432 |
| Database | loans |
| User | user |
| Password | password |

## API Эндпоинты

### POST /requests — Подача заявки на займ

**Запрос:**

```bash
curl -X POST http://localhost/requests \
  -H "Content-Type: application/json" \
  -d '{"user_id": 1, "amount": 3000, "term": 30}'
```

**Успешный ответ (201):**

```json
{
  "result": true,
  "id": 1
}
```

**Ошибка валидации (400):**

```json
{
  "result": false
}
```

### GET /processor — Обработка заявок

**Запрос:**

```bash
curl "http://localhost/processor?delay=5"
```

**Ответ (200):**

```json
{
  "result": true
}
```

## Затраченное время

~1 час
