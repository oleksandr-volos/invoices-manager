# Invoice Manager

## Стек технологій

| Частина | Технологія              |
|---------|-------------------------|
| Frontend | Nuxt 4, TailwindCSS 4   |
| Backend | PHP 8.3, Laravel 13     |
| База даних | PostgreSQL 16           |
| Середовище | Docker + docker-compose |
| Форми | vee-validate + zod      |

---

## Запуск проєкту

### Вимоги
- Docker + Docker Compose

### Підготовка середовища

Перед першим запуском потрібно створити Laravel env-файл:

```bash
cp backend/.env.example backend/.env
```

### Запуск одною командою

```bash
docker compose up --build
```

Після запуску:
- **Frontend**: http://localhost:3000
- **Backend API**: http://localhost:8000/api/invoices

### Зупинка

```bash
docker compose down
```

### Скидання даних

```bash
docker compose down -v
docker compose up --build
```

---

## API Endpoints

| Метод | URL | Опис |
|-------|-----|------|
| GET | `/api/invoices` | Список інвойсів (з пагінацією) |
| GET | `/api/invoices/{id}` | Деталі інвойсу |
| POST | `/api/invoices` | Створити інвойс |
| PUT | `/api/invoices/{id}` | Оновити інвойс (тільки `pending`) |

---

## Запитання з README

### 1. Як структурований frontend і backend?

**Backend (Laravel)**
```
app/
  Http/
    Controllers/InvoiceController.php   # Thin controller, делегує до сервісу
    Requests/
      StoreInvoiceRequest.php           # Валідація створення
      UpdateInvoiceRequest.php          # Валідація оновлення
  Models/Invoice.php                    # Eloquent model
  Services/InvoiceService.php           # Бізнес-логіка (CRUD + перевірки)
```

Принцип: контролери тонкі (тільки HTTP), бізнес-логіка — у сервісах, валідація — у Form Requests.

**Frontend (Nuxt)**
```
pages/
  invoices/
    index.vue       # Список з пагінацією
    [id].vue        # Деталі + форма редагування
components/
  StatusBadge.vue       # Кольоровий бейдж статусу
  InvoiceEditForm.vue   # Форма з vee-validate + zod
composables/
  useInvoices.ts        # Весь API-шар
types/
  invoice.ts            # TypeScript типи
```

### 2. Які компроміси зроблено і чому?
- **Без UUID** — використано auto-increment id для спрощення, UUID легко додати як `$table->uuid('id')->primary()`.
- **Без Auth** — згідно з умовами завдання.
- **PostgreSQL** — вибрано замість MySQL як більш строгий і сучасний варіант.

### 3. Що б покращити у production-версії?
- **UUID** замість auto-increment для публічних ID
- **Rate limiting** на API endpoints
- **Soft deletes** для інвойсів замість фізичного видалення
- **Audit log** — хто і коли змінював інвойс
- **Tests** — Feature тести для API, Unit тести для сервісу
- **CI/CD** pipeline з автоматичним деплоєм
- **Доопрацюваненя** функціоналу, створення інвойсу, автоматична зміна статусу по крону, якщо крайній термін оплати інвойсу вийшов.

### 4. Які UX edge cases враховано?

- **Заблокована форма** — якщо статус != `pending`, форма блокується з поясненням
- **Прострочений інвойс** — помаранчевий банер якщо `due_date < today` і статус `pending`
- **Skeleton loading** — замість порожнього екрану під час завантаження
- **Empty state** — якщо інвойсів немає
- **gross_amount авто** — перераховується в реальному часі, не редагується вручну
- **due_date >= issue_date** — валідація і на фронті (через zod + min attribute), і на бекенді
- **API помилки** — відображаються на рівні конкретних полів (з бекенду) або загально

---

## Структура проєкту

```
invoice-app/
├── docker-compose.yml
├── README.md
├── backend/               # Laravel Api
│   ├── Dockerfile
│   ├── app/
│   ├── database/
│   ├── routes/
│   └── ...
└── frontend/              # Nuxt
    ├── Dockerfile
    ├── nuxt.config.ts
    ├── app/
    │   ├── pages/
    │   ├── components/
    │   ├── composables/
    │   ├── types/
    │   └── ...
    └── ....  
 
```
