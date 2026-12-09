# Informe Fase 9E — Panel, cola y E2E

## Hecho
| Tarea | Resultado |
|---|---|
| Panel de estadísticas | Pasada única con cursor y proyección. 50 000 registros: 662 → 611 ms; memoria 108 → 28 MB. Salida idéntica (5 pruebas de caracterización). |
| `tareas:estado` | Resumen por estado, salida 1 si atascada (>300 s) o con fallidas; apagada = sin alarma. Aviso en log desde el procesador. |
| Guardia SSE | `php -S` no abre SSE: evita bloquear el servidor de un solo hilo. |
| E2E base vacía | 39/39 contra `ped_ci_dev` (reproduce el CI localmente). Cierre de sesión de `shell` más robusto (reintenta el clic). |
| E2E 2FA | `dosfactores.spec.js`: pide código, rechaza uno malo, entra con el bueno, no reutiliza el código. |

## Decisiones
- Pasada única en vez de agregaciones `$split`: conserva la semántica exacta; la ganancia real es de memoria, no de tiempo.
- `LOGIN_POR_MINUTO` configurable (defecto 5), alto solo en servidores E2E.

## Aplazado (no afecta hoy)
Índices de `uso()`, segundo lote i18n (507 textos), `busqueda:calentar`, iconos PWA maskable, inglés de textos migrados.

## Verificación
phpunit 470 OK (2602 aserciones), lint, Larastan, tipos, test:js 37 OK, Playwright 39/39 (base vacía).
