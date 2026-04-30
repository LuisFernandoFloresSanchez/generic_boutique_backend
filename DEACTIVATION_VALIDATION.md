# Validación de Stock para Desactivación de Categorías y Tallas

## Descripción

El sistema ahora incluye validaciones de seguridad que impiden desactivar categorías o tallas cuando existen productos con stock disponible. Esto previene la pérdida de datos y mantiene la integridad del inventario.

## Validaciones Implementadas

### 1. Desactivación de Categorías

#### **Endpoint:** `PATCH /api/categories/{id}/deactivate`

#### **Validación:**
- Verifica si existen productos con la categoría que tengan stock disponible
- Solo considera productos activos con size_products activos y stock > 0
- Agrupa por producto y suma el stock total

#### **Query de Validación:**
```sql
SELECT p.id, p.name, SUM(sp.stock) as total_stock
FROM category_products cp
JOIN products p ON cp.product_id = p.id
JOIN size_products sp ON p.id = sp.product_id
WHERE cp.category_id = ?
  AND cp.status = 1
  AND p.status = 1
  AND sp.status = 1
  AND sp.stock > 0
GROUP BY p.id, p.name
HAVING total_stock > 0
```

#### **Respuesta de Error (400):**
```json
{
  "error": "No se puede desactivar la categoría",
  "message": "Existen productos con esta categoría que tienen stock disponible",
  "products_with_stock": ["Camisa Azul", "Pantalón Negro", "Vestido Rojo"],
  "total_products": 3
}
```

### 2. Desactivación de Tallas

#### **Endpoint:** `PATCH /api/sizes/{id}/deactivate`

#### **Validación:**
- Verifica si existen size_products con la talla que tengan stock disponible
- Solo considera productos activos con size_products activos y stock > 0
- Incluye información detallada de color y stock por variante

#### **Query de Validación:**
```sql
SELECT p.id, p.name, sp.stock, sp.colorName
FROM size_products sp
JOIN products p ON sp.product_id = p.id
WHERE sp.size_id = ?
  AND sp.status = 1
  AND p.status = 1
  AND sp.stock > 0
```

#### **Respuesta de Error (400):**
```json
{
  "error": "No se puede desactivar la talla",
  "message": "Existen productos con esta talla que tienen stock disponible",
  "products_with_stock": [
    {
      "product_name": "Camisa Azul",
      "color": "Azul",
      "stock": 5
    },
    {
      "product_name": "Pantalón Negro",
      "color": "Negro",
      "stock": 3
    }
  ],
  "total_products": 2
}
```

## Flujo de Validación

### Para Categorías:
1. **Verificar existencia** de la categoría
2. **Buscar productos** con la categoría que tengan stock
3. **Si hay stock**: Retornar error con lista de productos
4. **Si no hay stock**: Permitir desactivación

### Para Tallas:
1. **Verificar existencia** de la talla
2. **Buscar size_products** con la talla que tengan stock
3. **Si hay stock**: Retornar error con detalles de productos
4. **Si no hay stock**: Permitir desactivación

## Criterios de Validación

### Productos Considerados:
- ✅ Productos activos (`status = 1`)
- ✅ Categorías activas en productos (`category_products.status = 1`)
- ✅ Size products activos (`size_products.status = 1`)
- ✅ Stock disponible (`stock > 0`)

### Productos Ignorados:
- ❌ Productos inactivos
- ❌ Categorías desactivadas en productos
- ❌ Size products inactivos
- ❌ Productos sin stock

## Casos de Uso

### Caso 1: Desactivación Exitosa
```json
// Request: PATCH /api/categories/5/deactivate
// Response: 200 OK
{
  "message": "Categoria desactivada satisfactoriamente."
}
```

### Caso 2: Desactivación Bloqueada por Stock
```json
// Request: PATCH /api/sizes/3/deactivate
// Response: 400 Bad Request
{
  "error": "No se puede desactivar la talla",
  "message": "Existen productos con esta talla que tienen stock disponible",
  "products_with_stock": [
    {
      "product_name": "Camisa Deportiva",
      "color": "Rojo",
      "stock": 8
    }
  ],
  "total_products": 1
}
```

## Manejo en Frontend

### Ejemplo de Manejo de Respuesta:
```javascript
const deactivateCategory = async (categoryId) => {
  try {
    const response = await api.patch(`/categories/${categoryId}/deactivate`);
    
    if (response.status === 200) {
      showSuccessMessage('Categoría desactivada exitosamente');
      refreshCategoriesList();
    }
  } catch (error) {
    if (error.response?.status === 400) {
      const { products_with_stock, total_products } = error.response.data;
      
      showErrorMessage(
        `No se puede desactivar. ${total_products} producto(s) con stock disponible: ${products_with_stock.join(', ')}`
      );
    } else {
      showErrorMessage('Error al desactivar la categoría');
    }
  }
};
```

### Ejemplo con React:
```jsx
const handleDeactivate = async (id, type) => {
  try {
    const endpoint = type === 'category' 
      ? `/categories/${id}/deactivate` 
      : `/sizes/${id}/deactivate`;
    
    const response = await api.patch(endpoint);
    
    if (response.status === 200) {
      setMessage('Desactivado exitosamente');
      refreshData();
    }
  } catch (error) {
    if (error.response?.status === 400) {
      const { products_with_stock, total_products } = error.response.data;
      
      setError(
        `No se puede desactivar. ${total_products} producto(s) con stock disponible.`
      );
      
      // Mostrar lista de productos en un modal o tooltip
      setProductsWithStock(products_with_stock);
    }
  }
};
```

## Ventajas del Sistema

1. **Integridad de Datos**: Previene pérdida de información de inventario
2. **Transparencia**: Informa exactamente qué productos impiden la desactivación
3. **Flexibilidad**: Permite desactivar cuando no hay stock disponible
4. **Seguridad**: Evita inconsistencias en el sistema de inventario
5. **UX Mejorada**: Proporciona información clara sobre por qué no se puede desactivar

## Recomendaciones

### Para Administradores:
- Revisar el stock de productos antes de intentar desactivar
- Considerar agotar el stock antes de desactivar categorías/tallas
- Usar la información de productos con stock para tomar decisiones

### Para el Frontend:
- Mostrar mensajes claros sobre productos con stock
- Considerar mostrar un modal con la lista de productos
- Proporcionar opciones para agotar stock o desactivar productos primero

### Para el Backend:
- Mantener logs de intentos de desactivación bloqueados
- Considerar notificaciones automáticas para administradores
- Implementar reportes de productos que impiden desactivaciones
