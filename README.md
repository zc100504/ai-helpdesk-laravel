# 🏡 Desa Punggul AI Helpdesk — Laravel Frontend

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?logo=laravel)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php)](https://php.net)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-Supabase-3ECF8E?logo=supabase)](https://supabase.com)

AI-driven FAQ and Help Desk Management System for
Desa Punggul Digital Village, Badung, Bali, Indonesia.

## Overview

This repository contains the Laravel frontend and
backend for the Desa Punggul Helpdesk system.
It provides:

- **Villager interface** — Bilingual (EN/ID) chat
  interface powered by RAG-based AI assistant "Sari"
- **Admin dashboard** — Ticket management with
  ML-powered triage recommendations
- **PIC dashboard** — Department-based ticket
  resolution workflow
- **Staff management** — Admin creates and manages
  PIC staff accounts

## System Architecture

```
Villager/Tourist (Browser)
    ↓
Laravel 12 Application (this repo)
├── Chat Interface → RAG Python Service
├── Ticket Management → Supabase PostgreSQL
├── Admin Dashboard → ML Predictions
└── PIC Dashboard → Resolution Workflow
    ↓
Supabase (PostgreSQL + pgvector)
```

## Tech Stack

| Component | Technology |
|-----------|-----------|
| Framework | Laravel 12, PHP 8.2 |
| Database | Supabase PostgreSQL |
| Frontend | Blade Templates, Plain CSS |
| Auth | Custom phone/email authentication |
| AI Integration | HTTP calls to Python RAG service |

## Prerequisites

- PHP 8.2+
- Composer
- Node.js 18+
- PostgreSQL client (pgsql PHP extension)

## Installation

### 1. Clone the repository
```bash
git clone https://github.com/YOUR_USERNAME/ai-helpdesk-laravel.git
cd ai-helpdesk-laravel
```

### 2. Install dependencies
```bash
composer install
npm install
npm run build
```

### 3. Configure environment
```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` with your credentials:
```env
DB_CONNECTION=pgsql
DB_HOST=aws-0-xx-xxxx-x.pooler.supabase.com
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres.your-project-ref
DB_PASSWORD=your-supabase-password

RAG_SERVICE_URL=http://127.0.0.1:8001
```

### 4. Run migrations and seeders
```bash
php artisan migrate
php artisan db:seed --class=AdminSeeder
php artisan db:seed --class=PicSeeder
```

### 5. Start development server
```bash
php artisan serve --port=8080
```

Visit `http://127.0.0.1:8080`

## Default Accounts

| Role | Credential | Password |
|------|-----------|----------|
| Admin | admin@desapunggul.id | Admin@2026 |
| Kasi Pelayanan | 081234560001 | Staff@2026 |
| Kasi Pemerintahan | 081234560002 | Staff@2026 |
| Kasi Kesejahteraan | 081234560003 | Staff@2026 |
| Sekretaris Desa | 081234560004 | Staff@2026 |
| Kepala Desa | 081234560005 | Kepala@2026 |

> ⚠️ Change all default passwords before
> deploying to production.

## Key Features

### Villager Features
- Bilingual chatbot (Bahasa Indonesia + English)
- AI-powered FAQ responses from village knowledge base
- 3-attempt clarification loop before ticket suggestion
- AI-summarised ticket submission
- Ticket status tracking via My Reports

### Admin Features
- Analytics dashboard (ML agreement rate, resolution time)
- ML triage recommendation (approve/override)
- Staff account management
- Google Drive knowledge base sync

### PIC Features
- Department-filtered ticket view
- Status updates (In Progress / On Hold / Resolved)
- Resolution notes with attribution

## Project Structure

```
app/
├── Http/Controllers/
│   ├── Admin/              # Admin controllers
│   ├── Auth/               # Authentication
│   ├── Pic/                # PIC controllers
│   ├── ChatController.php
│   └── TicketController.php
├── Models/
│   ├── User.php
│   ├── Conversation.php
│   ├── Message.php
│   ├── Ticket.php
│   └── MlPrediction.php
resources/views/
├── admin/                  # Admin dashboard
├── auth/                   # Login/Register
├── chat/                   # Chatbot interface
├── pic/                    # PIC dashboard
├── ticket/                 # Ticket forms
└── villager/               # My Reports
```

## Related Repository

Python RAG + ML Backend:
[ai-helpdesk-rag](https://github.com/YOUR_USERNAME/ai-helpdesk-rag)

## Academic Context

**Project:** BIT 304 Final Year Project
**Institution:** HELP University
**Student:** Lim Zhen Cong (B2301202)
**Supervisors:** Dr Umi Najiah, Dr Yudi Agusta,
                 Ms Anitha Velayutham
