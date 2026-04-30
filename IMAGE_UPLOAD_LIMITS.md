# Límites de Carga de Imágenes

## Configuración Actual

### Límites de PHP
- **upload_max_filesize**: 20MB
- **post_max_size**: 25MB  
- **memory_limit**: 256M
- **max_execution_time**: 300 segundos (5 minutos)

### Límites de Validación en Código
- **Tamaño máximo de imagen**: 20MB por imagen
- **Formato soportado**: Base64 (PNG, JPG, JPEG)

## Ubicación de Configuración

### Archivo de Configuración PHP
```
/opt/homebrew/etc/php/8.4/conf.d/upload-limits.ini
```

### Contenido del archivo:
```ini
upload_max_filesize = 20M
post_max_size = 25M
memory_limit = 256M
max_execution_time = 300
```

## Controladores con Validación

Los siguientes controladores incluyen validación de tamaño de imagen:

1. **ProductController** - Productos
2. **PromotionController** - Promociones  
3. **CategoryController** - Categorías
4. **UserController** - Perfiles de usuario

## Función de Validación

Cada controlador incluye la función `validateBase64ImageSize()` que:

- Calcula el tamaño real de la imagen base64
- Valida contra el límite máximo (20MB por defecto)
- Retorna error si excede el límite

## Cómo Cambiar los Límites

### Para cambiar límites de PHP:
1. Editar `/opt/homebrew/etc/php/8.4/conf.d/upload-limits.ini`
2. Reiniciar PHP: `brew services restart php`

### Para cambiar límites de validación en código:
1. Modificar el parámetro `$maxSizeMB` en las llamadas a `validateBase64ImageSize()`
2. Actualizar el mensaje de error correspondiente

## Notas Importantes

- El límite `post_max_size` debe ser mayor que `upload_max_filesize`
- El `memory_limit` debe ser suficiente para procesar las imágenes
- Las imágenes se procesan en base64, lo que aumenta el tamaño en ~33%
- El error 413 (Payload Too Large) indica que se excedió el límite del servidor web
