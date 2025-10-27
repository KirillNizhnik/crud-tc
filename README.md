# WordPress Site Management API

A Laravel-based API for managing WordPress websites, servers, and CDNs with secure credential storage and automated health checks.

## Purpose

This system provides a centralized backend for DevOps and web teams to:
- Manage multiple WordPress installations in one place.
- Store sensitive credentials securely using Laravel’s encryption.
- Verify accessibility of WordPress admin panels and logins.
- Track related servers and CDN configurations.
- Enforce user-level data isolation via JWT authentication.

## Core Features

- **CRUD for Sites, Servers, and CDNs**
- **Encrypted Credentials** (passwords, API keys, SSH keys)
- **WordPress Admin Health Check** via HTTP requests
- **JWT Authentication** with user-scoped data
- **Filtering, Sorting & Pagination** for better data control
- **RESTful JSON API** ready for frontend integration

## Project Structure

- `app/Models` – Eloquent models with encrypted casts
- `app/Http/Controllers` – RESTful API controllers
- `app/Services/UrlHealthCheckService.php` – WordPress health and login checks
- `database/migrations` – Database schema definitions
- `routes/api.php` – Protected API routes under `auth:api`

## Security Highlights

- All credentials encrypted at rest using Laravel `Crypt`
- Sensitive fields (`password`, `api_key`, `private_key`) hidden in responses
- JWT-based authentication for all protected endpoints
- User scoping ensures strict data isolation

## Quick Start
    Build and run the Docker containers:
   ```bash
    docker-compose up --build -d
