# Smiles and Sunshine Toys — AI-Powered E-Commerce & Customer Service Agent

A full-stack e-commerce platform integrated with a **LangChain + FastAPI AI Customer Service Agent**. The project keeps a traditional PHP/MySQL business backend intact while adding an independent Python AI layer with **Function Calling (Tool Calling)**, **read-only database access**, and **real-time SSE streaming** to a ChatGPT-style frontend.

🌐 **Live Demo:** https://smilesunshinetoys.shop  
*(AI Customer Service is available in the bottom-right corner of the customer dashboard.)*

---

## ✨ Highlights

- **AI Agent with Function Calling:** Uses LangChain Tool Calling to decide when to query real business data instead of hallucinating answers.
- **Two Database-Backed Tools:**
  - `check_order_status(order_id, customer_id)` — verifies order ownership and returns status, estimated delivery, item, quantity, and amount.
  - `search_toys(keyword)` — searches toy catalog by name/description and returns price and description.
- **Real-Time Streaming (SSE):** FastAPI streams LLM tokens and tool-call lifecycle events to a custom frontend via `fetch` + `ReadableStream`, producing a typewriter effect with tool status indicators.
- **Least-Privilege AI Database Access:** The Python service connects using a dedicated MySQL user (`ai_reader`) granted **SELECT only** on the target schema.
- **Non-Intrusive Architecture:** Existing PHP/MySQL business logic remains responsible for authentication, wishlist, orders, and dashboards; Python only handles AI orchestration and read-only queries.
- **Production Security & Reliability:**
  - CSRF protection on state-changing endpoints.
  - Hardened PHP sessions (`HttpOnly`, `Secure`, `SameSite=Lax`, session regeneration).
  - Transactional order creation with stock locking (`SELECT ... FOR UPDATE` + atomic stock decrement).
  - Email verification with expiring token and rate limiting.
  - Sales staff invitation flow with one-time expiring token; administrators never know employee passwords.
  - Nginx reverse proxy + sensitive directory/file blocking.
  - HTTPS via Let's Encrypt.
  - SPF / DKIM / DMARC configured for reliable email deliverability.

---

## 🧱 Tech Stack

**Frontend**
- HTML5, CSS3, Vanilla JavaScript (`fetch`, `ReadableStream`), jQuery (legacy dashboard pages)

**Business Backend**
- PHP 8.2 (PDO)
- MySQL 5.7 / MariaDB
- Composer (`phpmailer`, `vlucas/phpdotenv`)

**AI Backend**
- Python 3.11
- FastAPI + Uvicorn
- LangChain (`langchain`, `langchain-openai`)
- SQLAlchemy + PyMySQL
- OpenAI-compatible LLM API (DeepSeek)

**Infrastructure**
- Debian 12
- Nginx (reverse proxy, HTTPS, security rules)
- systemd (service management + memory limits)
- Let's Encrypt
- Tencent Enterprise Mail SMTP
- DNS: SPF / DKIM / DMARC

---

## 🏗 Architecture

```text
Browser (Chat UI)
   │  POST /ai-api/api/chat/stream  (SSE)
   ▼
Nginx Reverse Proxy (/ai-api/ -> 127.0.0.1:8000)
   │
   ▼
FastAPI + LangChain Agent
   │  1. LLM decides to call a tool
   │  2. Executes read-only SQL via SQLAlchemy
   │  3. Sends tool result back to LLM
   │  4. Streams final answer tokens via SSE
   ▼
MySQL (smile_sunshine)
   ▲
   │  SELECT only (ai_reader)
   │
PHP Business Backend (PDO)
   │  Login / Register / Wishlist / Orders / Admin / Sales
   ▼
MySQL (smile_sunshine)
```

---

## 🔐 Security Design

| Area | Implementation |
|------|----------------|
| AI Database Access | Dedicated `ai_reader` MySQL account with `SELECT` privilege only |
| Order Isolation | Tool query enforces `WHERE id = :order_id AND customer_id = :customer_id` |
| SQL Injection | Parameterized queries in both PHP PDO and Python SQLAlchemy |
| CSRF | Session-bound token verified with `hash_equals()` |
| Sessions | `HttpOnly`, `Secure`, `SameSite=Lax`, ID regeneration on login |
| Order Consistency | Transaction + row lock + conditional stock update |
| Email Verification | 64-char random token, 30-minute expiry, resend rate limit |
| Staff Invitation | 24-hour one-time token; admin never sets or sees staff password |
| Sensitive Files | `.env`, `vendor/`, `ai_backend/` blocked by Nginx |
| Admin Surface | Separate `/admin/` login path (can be layered with Basic Auth / IP allowlist) |

---

## 📦 Project Structure

```text
.
├── index.php
├── register.php
├── verify_email.php
├── set_password.php
├── customer_dashboard.php
├── sales_dashboard.php
├── logout.php
├── ai_chat.html
├── robots.txt
├── composer.json
├── composer.lock
├── smile_sunshine.sql
├── .env.example
├── .gitignore
├── admin/
│   ├── login.php
│   ├── dashboard.php
│   └── logout.php
├── css/
│   └── style.css
├── php/
│   ├── db_connection.php
│   ├── session_config.php
│   ├── csrf.php
│   ├── mailer.php
│   ├── login.php
│   ├── register.php
│   ├── resend_verification.php
│   ├── get_toys.php
│   ├── get_wishlist.php
│   ├── get_orders.php
│   ├── add_to_wishlist.php
│   ├── update_wishlist.php
│   ├── submit_order.php
│   └── update_order_status.php
└── ai_backend/
    ├── main.py
    ├── agent.py
    ├── database.py
    ├── requirements.txt
    └── .env.example
```

---

## 🚀 Setup

### 1. Database

Create a MySQL database named `smile_sunshine` and import `smile_sunshine.sql`.

Create the read-only account for the AI service:

```sql
CREATE USER 'ai_reader'@'localhost' IDENTIFIED BY 'your_readonly_password';
GRANT SELECT ON smile_sunshine.* TO 'ai_reader'@'localhost';
FLUSH PRIVILEGES;
```

Create an administrator account:

```bash
php -r 'echo password_hash("YourStrongAdminPassword", PASSWORD_DEFAULT), PHP_EOL;'
```

```sql
INSERT INTO admins (username, password)
VALUES ('admin', '$2y$10$REPLACE_WITH_GENERATED_HASH');
```

### 2. PHP Configuration

Copy `.env.example` to `.env` and fill in database, site URL, and SMTP settings.

```bash
composer install --no-dev --optimize-autoloader
chmod 640 .env
```

### 3. Python AI Backend

Copy `ai_backend/.env.example` to `ai_backend/.env` and configure LLM API credentials and the read-only MySQL account.

```bash
cd ai_backend
python3 -m venv venv
source venv/bin/activate
pip install -r requirements.txt
uvicorn main:app --host 127.0.0.1 --port 8000
```

Verify:

```bash
curl http://127.0.0.1:8000/health
# {"status":"ok"}
```

### 4. Nginx Reverse Proxy

Add inside the site `server {}` block:

```nginx
location /ai-api/ {
    proxy_pass http://127.0.0.1:8000/;
    proxy_http_version 1.1;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_buffering off;
    proxy_cache off;
    proxy_set_header X-Accel-Buffering no;
}

location ^~ /ai_backend/ { deny all; return 404; }
location ^~ /vendor/     { deny all; return 404; }
location ~ ^/(\.env|composer\.(json|lock)|.*\.sql)$ {
    deny all;
    return 404;
}
```

### 5. systemd Service (Production)

```ini
[Unit]
Description=AI Customer Service (FastAPI)
After=network.target mysql.service

[Service]
Type=simple
User=www
Group=www
WorkingDirectory=/path/to/project/ai_backend
Environment="PATH=/path/to/project/ai_backend/venv/bin"
ExecStart=/path/to/project/ai_backend/venv/bin/python -m uvicorn main:app --host 127.0.0.1 --port 8000
Restart=always
RestartSec=5
MemoryHigh=350M
MemoryMax=500M

[Install]
WantedBy=multi-user.target
```

---

## 🧪 Example AI Prompts

- “帮我找积木” → triggers `search_toys`
- “查订单 11” → triggers `check_order_status`
- “Do you have any science kits?” → triggers `search_toys`

---

## 📌 Notes

- `.env` files are excluded from version control.
- The AI backend only has `SELECT` permission on the business database.
- The public SQL file contains schema and sample toy catalog data only.
- Live demo may require re-enabling the AI service or issuing a fresh API key if paused.

---

## 📄 License

This project is built for educational and portfolio purposes.