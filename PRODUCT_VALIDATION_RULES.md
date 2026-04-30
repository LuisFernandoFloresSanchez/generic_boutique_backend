# Reglas de Validación para Productos

## Validaciones Mejoradas en ProductController

### Método `store` (Crear Producto)

#### Campos Obligatorios:
- **name**: `required|string|max:255|unique:products,name`
- **status**: `required|boolean`
- **attributes**: `required|array|min:1`

#### Validaciones de Atributos:
- **attributes.*.color**: `required|string|max:7` (código hexadecimal)
- **attributes.*.colorName**: `required|string|max:100`
- **attributes.*.sizes**: `required|array|min:1`
- **attributes.*.sizes.*.description**: `required|string|max:500`
- **attributes.*.sizes.*.size**: `required|string|max:50`
- **attributes.*.sizes.*.price**: `required|numeric|min:0.01|max:99999.99`
- **attributes.*.sizes.*.stock**: `required|integer|min:0|max:99999`

#### Validaciones Adicionales:
1. **Al menos una talla con stock > 0**: Al menos un color debe tener al menos una talla con stock mayor a 0
2. **Tallas válidas**: Todas las tallas deben existir en el sistema
3. **Imágenes válidas**: Las imágenes deben estar en formato base64 válido

### Método `update` (Actualizar Producto)

#### Campos Opcionales:
- **name**: `nullable|string|max:255`
- **brand**: `nullable|string|max:255`
- **attributes**: `nullable|array`

#### Validaciones de Atributos (si se envían):
- **attributes.*.color**: `nullable|string|max:7`
- **attributes.*.colorName**: `nullable|string|max:100`
- **attributes.*.sizes**: `nullable|array`
- **attributes.*.sizes.*.description**: `nullable|string|max:500`
- **attributes.*.sizes.*.size**: `nullable|string|max:50`
- **attributes.*.sizes.*.price**: `nullable|numeric|min:0.01|max:99999.99`
- **attributes.*.sizes.*.stock**: `nullable|integer|min:0|max:99999`

## Estructura de Respuesta de Error

### Formato Estándar:
```json
{
  "error": "Tipo de error",
  "message": "Descripción detallada del error",
  "errors": {
    "campo": ["Mensaje de validación"]
  },
  "field": "campo.específico" // Solo en algunos casos
}
```

### Ejemplos de Respuestas:

#### 1. Error de Validación General:
```json
{
  "error": "Error de validación en los datos del producto",
  "message": "Por favor, revisa los datos enviados",
  "errors": {
    "name": ["El campo nombre es obligatorio"],
    "attributes.0.colorName": ["El nombre del color es obligatorio"]
  }
}
```

#### 2. Error de Stock:
```json
{
  "error": "Stock inválido",
  "message": "Al menos un color debe tener al menos una talla con stock mayor a 0",
  "field": "attributes.*.sizes.*.stock"
}
```

#### 3. Error de Talla:
```json
{
  "error": "Talla no encontrada",
  "message": "La talla 'XL' no existe en el sistema. Verifica que la talla esté registrada.",
  "field": "attributes.*.sizes.*.size"
}
```

#### 4. Error de Categoría:
```json
{
  "error": "Categoría duplicada",
  "message": "La categoría con ID 5 ya está asociada al producto.",
  "field": "categories"
}
```

#### 5. Error de Imagen:
```json
{
  "error": "Error al procesar imagen",
  "message": "La imagen para el color 'Rojo' está mal formada. Verifica el formato base64."
}
```

## Códigos de Estado HTTP

- **422**: Error de validación (datos incorrectos)
- **400**: Error de solicitud (datos mal formados)
- **404**: Recurso no encontrado
- **500**: Error interno del servidor

## Validaciones Específicas

### Stock Mínimo
- Al menos un color debe tener al menos una talla con stock > 0
- No se permite crear productos sin stock disponible

### Precios
- Deben ser mayores a 0.01
- Máximo 99,999.99

### Colores
- Código hexadecimal máximo 7 caracteres (#RRGGBB)
- Nombre del color máximo 100 caracteres

### Descripciones
- Máximo 500 caracteres para descripción de talla
- Máximo 50 caracteres para nombre de talla

### Imágenes
- Formato base64 válido
- Tamaño máximo 20MB por imagen
- Se valida antes de procesar

## Manejo en Frontend

### Para Validaciones de Formulario:
```javascript
// Ejemplo de manejo de errores
try {
  const response = await api.createProduct(productData);
  // Éxito
} catch (error) {
  if (error.response?.status === 422) {
    const { error: errorType, message, errors, field } = error.response.data;
    
    // Mostrar mensaje general
    showNotification(message, 'error');
    
    // Mostrar errores específicos por campo
    if (errors) {
      Object.keys(errors).forEach(field => {
        showFieldError(field, errors[field][0]);
      });
    }
    
    // Resaltar campo específico si se proporciona
    if (field) {
      highlightField(field);
    }
  }
}
```

### Para Validaciones de Stock:
```javascript
// Validar antes de enviar
const hasValidStock = productData.attributes.some(attr => 
  attr.sizes.some(size => size.stock > 0)
);

if (!hasValidStock) {
  showNotification('Al menos un color debe tener stock disponible', 'warning');
  return;
}
```
