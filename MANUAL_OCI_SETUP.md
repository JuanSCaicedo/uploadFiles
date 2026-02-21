# Manual Completo: Integración de Laravel con Oracle Cloud Object Storage (OCI)

## Tabla de Contenidos
1. [Requisitos Previos](#requisitos-previos)
2. [Configuración en Oracle Cloud](#configuración-en-oracle-cloud)
3. [Instalación de Dependencias](#instalación-de-dependencias)
4. [Configuración en Laravel](#configuración-en-laravel)
5. [Implementación del Código](#implementación-del-código)
6. [Pruebas y Validación](#pruebas-y-validación)
7. [Solución de Problemas](#solución-de-problemas)

---

## 1. Requisitos Previos

### Software Necesario
- PHP >= 8.1
- Composer
- Laravel 11.x
- Cuenta de Oracle Cloud Infrastructure (OCI)

### Extensiones PHP Requeridas
```bash
php -m | grep -E 'curl|openssl|json|mbstring'
```

---

## 2. Configuración en Oracle Cloud

### 2.1 Crear un Bucket en OCI

1. **Acceder a OCI Console**
   - Ir a: `https://cloud.oracle.com/`
   - Iniciar sesión con tu cuenta

2. **Crear Bucket**
   - Navegar a: `Storage` → `Buckets`
   - Click en `Create Bucket`
   - Configurar:
     - **Bucket Name**: `juandevops-storage` (tu nombre preferido)
     - **Default Storage Tier**: Standard
     - **Encryption**: Encrypt using Oracle managed keys
     - **Emit Object Events**: No (opcional)

3. **Configurar Visibilidad**
   - Dejar como `Private` para mayor seguridad
   - O configurar como `Public` si necesitas URLs públicas

### 2.2 Obtener Credenciales de Acceso

#### Paso 1: Obtener el Namespace
1. En OCI Console, ir a: `Administration` → `Tenancy Details`
2. Copiar el valor de **Object Storage Namespace**
   - Ejemplo: `axuvforhb3ov`

#### Paso 2: Crear Customer Secret Keys (Credenciales S3)
1. Ir a: `Identity & Security` → `Users`
2. Seleccionar tu usuario
3. En el menú lateral izquierdo: `Customer Secret Keys`
4. Click en `Generate Secret Key`
5. Ingresar una descripción: `Laravel App Access`
6. **IMPORTANTE**: Copiar inmediatamente:
   - **Access Key**: Similar a `576e6cfd67e41ed93ee71f860295c0b21f43c789`
   - **Secret Key**: Similar a `Xj2B/nMtMl/sAPjb3ztpQsnL1sP1EFRnDENy1NO0NnA=`
   - ⚠️ **La Secret Key solo se muestra una vez**

#### Paso 3: Identificar tu Región
Regiones comunes de OCI:
- `us-ashburn-1` (US East - Ashburn)
- `us-phoenix-1` (US West - Phoenix)
- `sa-bogota-1` (South America - Bogotá)
- `sa-saopaulo-1` (South America - São Paulo)
- `sa-santiago-1` (South America - Santiago)

### 2.3 Datos Recopilados

Al finalizar, debes tener:

```
✓ Namespace: axuvforhb3ov
✓ Bucket Name: juandevops-storage
✓ Region: sa-bogota-1
✓ Access Key ID: 576e6cfd67e41ed93ee71f860295c0b21f43c789
✓ Secret Access Key: Xj2B/nMtMl/sAPjb3ztpQsnL1sP1EFRnDENy1NO0NnA=
```

---

## 3. Instalación de Dependencias

### 3.1 Instalar AWS SDK para PHP

Laravel usa el adaptador S3 de AWS que es compatible con OCI:

```bash
cd tu-proyecto-laravel
composer require league/flysystem-aws-s3-v3 "^3.0"
```

### 3.2 Verificar Instalación

```bash
composer show league/flysystem-aws-s3-v3
```

Debe mostrar la versión instalada (ej: `3.31.0`)

---

## 4. Configuración en Laravel

### 4.1 Configurar Variables de Entorno

Editar el archivo `.env` en la raíz del proyecto:

```env
# Configuración del sistema de archivos
FILESYSTEM_DISK=oci

# Credenciales de Oracle Cloud Object Storage
OCI_ACCESS_KEY_ID=576e6cfd67e41ed93ee71f860295c0b21f43c789
OCI_SECRET_ACCESS_KEY=Xj2B/nMtMl/sAPjb3ztpQsnL1sP1EFRnDENy1NO0NnA=
OCI_DEFAULT_REGION=sa-bogota-1
OCI_BUCKET=juandevops-storage
OCI_NAMESPACE=axuvforhb3ov

# Endpoint de OCI (usar API compatible con S3)
OCI_ENDPOINT=https://axuvforhb3ov.compat.objectstorage.sa-bogota-1.oraclecloud.com

# Desactivar verificación SSL en desarrollo (activar en producción)
AWS_ENDPOINT_SSL_VERIFY=false
```

#### Formato del Endpoint OCI

El endpoint sigue este formato:
```
https://{NAMESPACE}.compat.objectstorage.{REGION}.oraclecloud.com
```

Ejemplos:
- `https://axuvforhb3ov.compat.objectstorage.sa-bogota-1.oraclecloud.com`
- `https://axuvforhb3ov.compat.objectstorage.us-phoenix-1.oraclecloud.com`

### 4.2 Configurar Filesystems

Editar `config/filesystems.php`:

```php
<?php

return [
    
    'default' => env('FILESYSTEM_DISK', 'local'),

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
        ],

        // Configuración para Oracle Cloud Object Storage
        'oci' => [
            'driver' => 's3',
            'key' => env('OCI_ACCESS_KEY_ID'),
            'secret' => env('OCI_SECRET_ACCESS_KEY'),
            'region' => env('OCI_DEFAULT_REGION'),
            'bucket' => env('OCI_BUCKET'),
            'endpoint' => env('OCI_ENDPOINT'),
            'use_path_style_endpoint' => true,
            'http' => [
                'verify' => env('AWS_ENDPOINT_SSL_VERIFY', true),
            ],
            'throw' => false,
            'report' => false,
        ],
    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],
];
```

### 4.3 Limpiar Cache

```bash
php artisan config:clear
php artisan cache:clear
```

---

## 5. Implementación del Código

### 5.1 Controlador de Archivos

Crear `app/Http/Controllers/FileUploadController.php`:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FileUploadController extends Controller
{
    /**
     * Listar archivos del bucket OCI
     */
    public function index()
    {
        // Obtener todos los archivos de la carpeta 'uploads'
        $files = Storage::disk('oci')->files('uploads');
        $fileList = [];

        foreach ($files as $file) {
            $fileList[] = [
                'name' => basename($file),
                'size' => Storage::disk('oci')->size($file),
                'url' => Storage::disk('oci')->url($file),
                'date' => date('Y-m-d H:i:s', Storage::disk('oci')->lastModified($file))
            ];
        }

        return view('upload', ['files' => $fileList]);
    }

    /**
     * Subir archivo a OCI
     */
    public function upload(Request $request)
    {
        // Validar archivo
        $request->validate([
            'file' => 'required|file|max:10240', // máximo 10MB
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            
            // Generar nombre único
            $filename = time() . '_' . $file->getClientOriginalName();
            
            // Subir a OCI en la carpeta 'uploads'
            $path = $file->storeAs('uploads', $filename, 'oci');
            
            return redirect()->route('upload.index')
                ->with('success', 'Archivo subido exitosamente a OCI: ' . $filename);
        }

        return redirect()->route('upload.index')
            ->with('error', 'No se pudo subir el archivo.');
    }

    /**
     * Descargar archivo de OCI
     */
    public function download($filename)
    {
        $path = 'uploads/' . $filename;
        
        if (Storage::disk('oci')->exists($path)) {
            return Storage::disk('oci')->download($path);
        }
        
        return redirect()->route('upload.index')
            ->with('error', 'Archivo no encontrado.');
    }

    /**
     * Eliminar archivo de OCI
     */
    public function delete($filename)
    {
        $path = 'uploads/' . $filename;
        
        if (Storage::disk('oci')->exists($path)) {
            Storage::disk('oci')->delete($path);
            
            return redirect()->route('upload.index')
                ->with('success', 'Archivo eliminado exitosamente de OCI.');
        }
        
        return redirect()->route('upload.index')
            ->with('error', 'Archivo no encontrado.');
    }
}
```

### 5.2 Rutas

Agregar en `routes/web.php`:

```php
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FileUploadController;

Route::get('/', [FileUploadController::class, 'index'])->name('upload.index');
Route::post('/upload', [FileUploadController::class, 'upload'])->name('upload.store');
Route::get('/download/{filename}', [FileUploadController::class, 'download'])->name('upload.download');
Route::delete('/delete/{filename}', [FileUploadController::class, 'delete'])->name('upload.delete');
```

### 5.3 Vista de Upload

Crear `resources/views/upload.blade.php`:

```blade
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subir Archivos a OCI</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
        }
        .upload-form {
            border: 2px dashed #ccc;
            padding: 20px;
            text-align: center;
            margin-bottom: 30px;
        }
        .file-list {
            list-style: none;
            padding: 0;
        }
        .file-item {
            background: #f5f5f5;
            padding: 10px;
            margin: 5px 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn {
            padding: 8px 16px;
            text-decoration: none;
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 4px;
        }
        .btn-primary { background: #007bff; }
        .btn-danger { background: #dc3545; }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <h1>📁 Gestor de Archivos - Oracle Cloud Storage</h1>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif

    <div class="upload-form">
        <h2>Subir Archivo</h2>
        <form action="{{ route('upload.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="file" name="file" required>
            <button type="submit" class="btn btn-primary">Subir a OCI</button>
        </form>
    </div>

    <h2>Archivos en OCI ({{ count($files) }})</h2>
    <ul class="file-list">
        @forelse($files as $file)
            <li class="file-item">
                <div>
                    <strong>{{ $file['name'] }}</strong><br>
                    <small>{{ number_format($file['size'] / 1024, 2) }} KB - {{ $file['date'] }}</small>
                </div>
                <div>
                    <a href="{{ route('upload.download', $file['name']) }}" class="btn btn-primary">Descargar</a>
                    <form action="{{ route('upload.delete', $file['name']) }}" method="POST" style="display:inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger" onclick="return confirm('¿Eliminar archivo?')">Eliminar</button>
                    </form>
                </div>
            </li>
        @empty
            <li class="file-item">No hay archivos en el bucket</li>
        @endforelse
    </ul>
</body>
</html>
```

---

## 6. Pruebas y Validación

### 6.1 Crear Ruta de Diagnóstico

Agregar en `routes/web.php`:

```php
use Illuminate\Support\Facades\Storage;

Route::get('/test-oci', function () {
    $results = [];
    
    // 1. Verificar configuración
    $results['config'] = [
        'driver' => config('filesystems.disks.oci.driver'),
        'key' => config('filesystems.disks.oci.key') ? 'Configurado ✓' : 'NO configurado ✗',
        'secret' => config('filesystems.disks.oci.secret') ? 'Configurado ✓' : 'NO configurado ✗',
        'region' => config('filesystems.disks.oci.region'),
        'bucket' => config('filesystems.disks.oci.bucket'),
        'endpoint' => config('filesystems.disks.oci.endpoint'),
    ];
    
    // 2. Test de escritura
    try {
        Storage::disk('oci')->put('test.txt', 'Test file at ' . now());
        $results['write_test'] = 'SUCCESS ✓';
    } catch (\Exception $e) {
        $results['write_test'] = 'ERROR ✗: ' . $e->getMessage();
    }
    
    // 3. Test de lectura
    try {
        if (Storage::disk('oci')->exists('test.txt')) {
            $content = Storage::disk('oci')->get('test.txt');
            $results['read_test'] = 'SUCCESS ✓';
        }
    } catch (\Exception $e) {
        $results['read_test'] = 'ERROR ✗: ' . $e->getMessage();
    }
    
    // 4. Test de listado
    try {
        $files = Storage::disk('oci')->files();
        $results['list_test'] = 'SUCCESS ✓ (' . count($files) . ' archivos)';
        $results['files'] = $files;
    } catch (\Exception $e) {
        $results['list_test'] = 'ERROR ✗: ' . $e->getMessage();
    }
    
    // 5. Test de eliminación
    try {
        Storage::disk('oci')->delete('test.txt');
        $results['delete_test'] = 'SUCCESS ✓';
    } catch (\Exception $e) {
        $results['delete_test'] = 'ERROR ✗: ' . $e->getMessage();
    }
    
    return response()->json($results, 200, [], JSON_PRETTY_PRINT);
});
```

### 6.2 Ejecutar Pruebas

```bash
# Limpiar cache
php artisan config:clear
php artisan cache:clear

# Iniciar servidor
php artisan serve
```

Abrir en navegador:
- `http://127.0.0.1:8000/test-oci` - Ver diagnóstico completo
- `http://127.0.0.1:8000` - Usar la aplicación

---

## 7. Solución de Problemas

### Error: SSL Certificate Problem

**Síntoma**: `cURL error 60: SSL certificate problem`

**Solución**:
```env
AWS_ENDPOINT_SSL_VERIFY=false
```

⚠️ **Solo para desarrollo**. En producción, usar certificados válidos.

### Error: 404 Not Found

**Síntoma**: `404 Not Found` al listar archivos

**Causas posibles**:
1. Endpoint incorrecto
2. Bucket no existe
3. Región incorrecta

**Solución**:
```env
# Verificar formato del endpoint
OCI_ENDPOINT=https://{NAMESPACE}.compat.objectstorage.{REGION}.oraclecloud.com

# Ejemplo correcto:
OCI_ENDPOINT=https://axuvforhb3ov.compat.objectstorage.sa-bogota-1.oraclecloud.com
```

### Error: Access Denied

**Síntoma**: `403 Forbidden` o `Access Denied`

**Causas**:
1. Credenciales incorrectas
2. Customer Secret Key expirada o revocada
3. Permisos de bucket incorrectos

**Solución**:
1. Verificar Access Key y Secret Key
2. Generar nuevas Customer Secret Keys en OCI
3. Verificar políticas de IAM en OCI

### Error: Unable to resolve host

**Síntoma**: `Could not resolve host`

**Causas**:
1. Endpoint mal formado
2. Problemas de DNS
3. Namespace incorrecto

**Solución**:
```bash
# Verificar conectividad
ping axuvforhb3ov.compat.objectstorage.sa-bogota-1.oraclecloud.com

# Verificar namespace en OCI Console
```

---

## 8. Operaciones Avanzadas

### 8.1 Subir Archivos Grandes

```php
// Aumentar límite de memoria y tiempo
ini_set('memory_limit', '512M');
set_time_limit(300);

// Subir en chunks
$path = Storage::disk('oci')->putFile('uploads', $file, [
    'visibility' => 'public',
    'ContentType' => $file->getMimeType(),
]);
```

### 8.2 Generar URLs Temporales (Pre-signed URLs)

```php
use Aws\S3\S3Client;

// Obtener cliente S3
$client = Storage::disk('oci')->getClient();

// Generar URL temporal (válida por 1 hora)
$command = $client->getCommand('GetObject', [
    'Bucket' => config('filesystems.disks.oci.bucket'),
    'Key' => 'uploads/archivo.pdf'
]);

$request = $client->createPresignedRequest($command, '+1 hour');
$presignedUrl = (string) $request->getUri();
```

### 8.3 Copiar Archivos

```php
// Copiar dentro del mismo bucket
Storage::disk('oci')->copy('uploads/origen.jpg', 'backup/destino.jpg');

// Mover archivo
Storage::disk('oci')->move('uploads/viejo.jpg', 'uploads/nuevo.jpg');
```

### 8.4 Obtener Metadatos

```php
$metadata = [
    'size' => Storage::disk('oci')->size('uploads/archivo.pdf'),
    'mime' => Storage::disk('oci')->mimeType('uploads/archivo.pdf'),
    'modified' => Storage::disk('oci')->lastModified('uploads/archivo.pdf'),
    'visibility' => Storage::disk('oci')->getVisibility('uploads/archivo.pdf'),
];
```

---

## 9. Mejores Prácticas

### 9.1 Seguridad

✅ **Hacer**:
- Usar variables de entorno para credenciales
- Activar SSL en producción (`AWS_ENDPOINT_SSL_VERIFY=true`)
- Implementar validación de archivos
- Limitar tamaño de archivos
- Validar tipos MIME

❌ **Evitar**:
- Hardcodear credenciales en el código
- Deshabilitar SSL en producción
- Permitir subida de archivos sin validación
- Exponer credenciales en repositorios

### 9.2 Performance

```php
// Usar streaming para archivos grandes
Storage::disk('oci')->writeStream('path/to/file.zip', $resource);

// Batch operations
$files = ['file1.txt', 'file2.txt', 'file3.txt'];
foreach ($files as $file) {
    Storage::disk('oci')->delete($file);
}
```

### 9.3 Manejo de Errores

```php
try {
    Storage::disk('oci')->put('file.txt', 'content');
} catch (\Exception $e) {
    Log::error('OCI Upload failed: ' . $e->getMessage());
    return back()->with('error', 'Error al subir archivo');
}
```

---

## 10. Comandos Útiles

```bash
# Limpiar todo el cache
php artisan optimize:clear

# Ver configuración actual
php artisan config:show filesystems.disks.oci

# Ver rutas
php artisan route:list

# Generar clave de aplicación
php artisan key:generate
```

---

## 11. Recursos Adicionales

### Documentación Oficial
- [Oracle Cloud Object Storage](https://docs.oracle.com/en-us/iaas/Content/Object/home.htm)
- [Laravel File Storage](https://laravel.com/docs/11.x/filesystem)
- [Flysystem AWS S3 Adapter](https://flysystem.thephpleague.com/docs/adapter/aws-s3/)

### Endpoints por Región
```
us-ashburn-1: https://{namespace}.compat.objectstorage.us-ashburn-1.oraclecloud.com
us-phoenix-1: https://{namespace}.compat.objectstorage.us-phoenix-1.oraclecloud.com
sa-bogota-1: https://{namespace}.compat.objectstorage.sa-bogota-1.oraclecloud.com
sa-saopaulo-1: https://{namespace}.compat.objectstorage.sa-saopaulo-1.oraclecloud.com
eu-frankfurt-1: https://{namespace}.compat.objectstorage.eu-frankfurt-1.oraclecloud.com
```

---

## 12. Checklist de Implementación

- [ ] Cuenta de OCI creada
- [ ] Bucket creado en OCI
- [ ] Customer Secret Keys generadas
- [ ] Namespace identificado
- [ ] Región identificada
- [ ] Dependencias instaladas (`league/flysystem-aws-s3-v3`)
- [ ] Variables de entorno configuradas en `.env`
- [ ] Configuración agregada en `filesystems.php`
- [ ] Controlador implementado
- [ ] Rutas configuradas
- [ ] Vista creada
- [ ] Pruebas ejecutadas (`/test-oci`)
- [ ] Validación de subida funcional
- [ ] Validación de descarga funcional
- [ ] Validación de eliminación funcional

---

**¡Felicidades! Tu aplicación Laravel ahora está completamente integrada con Oracle Cloud Object Storage.**

Para soporte adicional, consulta la documentación oficial o contacta al equipo de desarrollo.
