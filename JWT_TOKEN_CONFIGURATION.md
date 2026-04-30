# Configuración del Tiempo de Vida del Token JWT

## 🔧 **Configuración Actual**

He modificado el archivo `config/jwt.php` para incrementar el tiempo de vida del token a **1 mes (30 días)**.

### **Cambio Realizado:**

```php
// Antes
'ttl' => env('JWT_TTL', 60), // 1 hora

// Después  
'ttl' => env('JWT_TTL', 43200), // 30 días (1 mes)
```

## 📋 **Opciones de Configuración**

### **1. Usar el valor por defecto (Recomendado)**
El token ahora expira en **30 días** por defecto.

### **2. Configurar en archivo .env (Más flexible)**
Si tienes un archivo `.env`, puedes agregar esta línea:

```env
JWT_TTL=43200
```

**Valores comunes:**
- `60` = 1 hora
- `1440` = 1 día (24 horas)
- `10080` = 1 semana (7 días)
- `43200` = 1 mes (30 días)
- `null` = Nunca expira (no recomendado)

## 🔄 **Refresh Token**

El refresh token también está configurado para **2 semanas** por defecto:

```php
'refresh_ttl' => env('JWT_REFRESH_TTL', 20160), // 2 semanas
```

Si quieres incrementarlo también, puedes modificar el archivo `.env`:

```env
JWT_REFRESH_TTL=43200
```

## 🚀 **Aplicar Cambios**

### **1. Limpiar caché de configuración:**
```bash
php artisan config:clear
php artisan config:cache
```

### **2. Reiniciar el servidor:**
```bash
php artisan serve
```

## ✅ **Resultado**

- ✅ **Token principal**: Expira en 30 días (1 mes)
- ✅ **Refresh token**: Disponible por 2 semanas
- ✅ **Usuarios**: No necesitan volver a iniciar sesión por 1 mes
- ✅ **Seguridad**: Mantiene la funcionalidad de refresh

## 📝 **Notas Importantes**

1. **Seguridad**: Un token de 1 mes es más conveniente pero menos seguro
2. **Refresh**: Los usuarios pueden renovar su token antes de que expire
3. **Logout**: Los usuarios pueden cerrar sesión manualmente en cualquier momento
4. **Producción**: Considera usar valores más cortos en producción

## 🔍 **Verificar Configuración**

Para verificar que la configuración se aplicó correctamente:

1. **Inicia sesión** con un usuario
2. **Guarda el token** recibido
3. **Espera** o simula el paso del tiempo
4. **Verifica** que el token sigue siendo válido

**¡Los tokens de sesión ahora durarán 1 mes por defecto!**
