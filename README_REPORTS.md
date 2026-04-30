# Reportes del Sistema - Documentación

## Descripción General

Este módulo proporciona endpoints para generar reportes administrativos del sistema de boutique. Todos los endpoints están protegidos y solo pueden ser accedidos por administradores autenticados.

## Endpoints Disponibles

### 1. Reporte de Ventas
**GET** `/api/admin/reports/sales`

Genera un reporte de ventas por período específico.

#### Parámetros:
- `period` (requerido): Tipo de período (`daily`, `weekly`, `monthly`, `yearly`)
- `start_date` (opcional): Fecha de inicio (YYYY-MM-DD)
- `end_date` (opcional): Fecha de fin (YYYY-MM-DD)

#### Ejemplo de uso:
```bash
curl -X GET "http://localhost:8000/api/admin/reports/sales?period=monthly&start_date=2024-01-01&end_date=2024-12-31" \
  -H "Authorization: Bearer {admin_token}"
```

#### Respuesta:
```json
{
  "success": true,
  "data": {
    "period": "monthly",
    "total_orders": 150,
    "total_revenue": 45000.50,
    "average_order_value": 300.00,
    "sales_data": [
      {
        "period": "2024-01",
        "orders_count": 25,
        "revenue": 7500.00,
        "average_order": 300.00
      }
    ]
  }
}
```

### 2. Productos Más Vendidos
**GET** `/api/admin/reports/best-selling-products`

Lista los productos más vendidos en un período específico.

#### Parámetros:
- `limit` (opcional): Número de productos a mostrar (default: 10)
- `start_date` (opcional): Fecha de inicio (YYYY-MM-DD)
- `end_date` (opcional): Fecha de fin (YYYY-MM-DD)

#### Ejemplo de uso:
```bash
curl -X GET "http://localhost:8000/api/admin/reports/best-selling-products?limit=5&start_date=2024-01-01" \
  -H "Authorization: Bearer {admin_token}"
```

#### Respuesta:
```json
{
  "success": true,
  "data": [
    {
      "product_id": 1,
      "product_name": "Blusa",
      "brand": "H&M",
      "total_quantity_sold": 150,
      "total_revenue": 30000.00,
      "average_price": 200.00
    }
  ]
}
```

### 3. Reporte de Nuevos Usuarios
**GET** `/api/admin/reports/new-users`

Genera un reporte de nuevos usuarios registrados por período.

#### Parámetros:
- `period` (requerido): Tipo de período (`daily`, `weekly`, `monthly`, `yearly`)
- `start_date` (opcional): Fecha de inicio (YYYY-MM-DD)
- `end_date` (opcional): Fecha de fin (YYYY-MM-DD)

#### Ejemplo de uso:
```bash
curl -X GET "http://localhost:8000/api/admin/reports/new-users?period=monthly" \
  -H "Authorization: Bearer {admin_token}"
```

#### Respuesta:
```json
{
  "success": true,
  "data": {
    "period": "monthly",
    "total_new_users": 45,
    "growth_rate": 12.5,
    "users_data": [
      {
        "period": "2024-01",
        "new_users_count": 15,
        "active_users": 12
      }
    ]
  }
}
```

### 4. Usuarios Frecuentes
**GET** `/api/admin/reports/frequent-users`

Lista los usuarios que más órdenes han realizado, incluyendo información completa del usuario y estadísticas de compras.

#### Parámetros:
- `limit` (opcional): Número de usuarios a mostrar (default: 10, máximo: 100)
- `start_date` (opcional): Fecha de inicio (YYYY-MM-DD)
- `end_date` (opcional): Fecha de fin (YYYY-MM-DD)

#### Ejemplo de uso:
```bash
curl -X GET "http://localhost:8000/api/admin/reports/frequent-users?limit=5" \
  -H "Authorization: Bearer {admin_token}"
```

#### Respuesta:
```json
{
  "success": true,
  "data": {
    "users": [
      {
        "user_id": 1,
        "user_name": "Juan Pérez",
        "user_email": "juan@example.com",
        "user_phone": "+1234567890",
        "total_orders": 25,
        "total_spent": 7500.00,
        "average_order_value": 300.00,
        "last_order_date": "2024-01-15T10:30:00Z"
      }
    ],
    "summary": {
      "total_users": 10,
      "total_orders": 150,
      "total_revenue": 45000.00,
      "average_order_value": 300.00
    },
    "period": {
      "start_date": "2024-01-01",
      "end_date": "2024-12-31"
    }
  }
}
```

### 5. Resumen del Dashboard
**GET** `/api/admin/reports/dashboard-summary`

Proporciona un resumen general de estadísticas para el dashboard.

#### Parámetros:
- `period` (opcional): Período de reporte (`today`, `week`, `month`, `year`)

#### Ejemplo de uso:
```bash
curl -X GET "http://localhost:8000/api/admin/reports/dashboard-summary?period=month" \
  -H "Authorization: Bearer {admin_token}"
```

#### Respuesta:
```json
{
  "success": true,
  "data": {
    "period": "month",
    "total_orders": 150,
    "total_revenue": 45000.50,
    "new_users": 25,
    "active_products": 120,
    "average_order_value": 300.00,
    "top_selling_product": {
      "name": "Blusa",
      "quantity_sold": 45
    }
  }
}
```

## Autenticación

Todos los endpoints requieren autenticación con token JWT de administrador. Incluye el header:

```
Authorization: Bearer {admin_token}
```

## Filtros y Parámetros

### Períodos Disponibles:
- `daily`: Agrupa por días
- `weekly`: Agrupa por semanas
- `monthly`: Agrupa por meses
- `yearly`: Agrupa por años

### Fechas:
- Formato: YYYY-MM-DD
- Si no se especifican fechas, se usan valores por defecto:
  - Para reportes de ventas: mes actual
  - Para otros reportes: últimos 6 meses

### Límites:
- Para listas de productos/usuarios: 1-100 elementos
- Por defecto: 10 elementos

## Consideraciones Técnicas

1. **Rendimiento**: Los reportes utilizan consultas SQL optimizadas con índices en las fechas.
2. **Filtros**: Se excluyen automáticamente las órdenes canceladas.
3. **Cálculos**: Los totales y promedios se calculan en tiempo real.
4. **Seguridad**: Solo administradores pueden acceder a estos endpoints.
5. **Compatibilidad MySQL**: Las consultas están optimizadas para ser compatibles con la configuración estricta de MySQL GROUP BY.

## Ejemplos de Integración Frontend

### React/JavaScript:
```javascript
const fetchSalesReport = async (period, startDate, endDate) => {
  const response = await fetch(`/api/admin/reports/sales?period=${period}&start_date=${startDate}&end_date=${endDate}`, {
    headers: {
      'Authorization': `Bearer ${adminToken}`,
      'Content-Type': 'application/json'
    }
  });
  return await response.json();
};
```

### Vue.js:
```javascript
async getSalesReport() {
  try {
    const response = await this.$http.get('/api/admin/reports/sales', {
      params: {
        period: this.selectedPeriod,
        start_date: this.startDate,
        end_date: this.endDate
      }
    });
    this.salesData = response.data.data;
  } catch (error) {
    console.error('Error fetching sales report:', error);
  }
}
```

## Notas Importantes

1. Todos los endpoints devuelven respuestas en formato JSON
2. Los valores monetarios se redondean a 2 decimales
3. Las fechas se devuelven en formato ISO 8601
4. Los reportes no incluyen órdenes canceladas
5. Solo se consideran usuarios con rol "cliente" para reportes de usuarios
