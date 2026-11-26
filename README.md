<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## OpenRouter assessment analysis

The assessment result page can include an optional AI second opinion based on the already-computed technical and economic results. Configure these server-side environment variables to enable it:

- `OPENROUTER_API_KEY`: secret API key; keep it out of source control and browser code.
- `OPENROUTER_MODEL`: model identifier; defaults to `openai/gpt-4o-mini`.
- `OPENROUTER_BASE_URL`: OpenRouter API base URL; defaults to `https://openrouter.ai/api/v1`.
- `OPENROUTER_CONNECT_TIMEOUT`: connection timeout in seconds; defaults to `2`.
- `OPENROUTER_TIMEOUT`: total request timeout in seconds; defaults to `20` (allowed range: connection timeout to `60`).

The result view does not call OpenRouter automatically. The user must submit the “Minta analisis AI” form to request an analysis; this sends the existing assessment context to OpenRouter, then validates ordinary JSON text on the server (optionally accepting a JSON code fence). Valid output is cached for 24 hours using the assessment context, prompt version, and configured model; rate limits are cached for five minutes, timeouts for one minute, and invalid responses or other connection failures for 30 seconds. Numeric claims are accepted only when present in the assessment context. The AI analysis is supplementary and never changes the expert-system result or purchase recommendation. If OpenRouter is unavailable, the deterministic result remains available.

The default model was changed to `openai/gpt-4o-mini` to reduce latency for a lightweight second-opinion summary. If a provider or model is slow, lower the context size or increase the timeout only after validating live latency.

The AI vocabulary is separate from application labels: `LAYAK` can align with `POTENTIALLY_WORTHWHILE` or `WORTHWHILE_WITH_REPAIRS`; `BERSYARAT` can align with `WORTHWHILE_WITH_REPAIRS`, `NEGOTIATE_OR_REVIEW`, or `INSUFFICIENT_INFORMATION`; `TIDAK LAYAK` can align with `NOT_ECONOMICALLY_ATTRACTIVE`. Missing checks, blockers, and incomplete economic data require `REVIEW_REQUIRED` in the displayed consistency status.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
