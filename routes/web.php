<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\FileUploadController;

Route::get('/', [FileUploadController::class, 'index'])->name('upload.index');
Route::post('/upload', [FileUploadController::class, 'upload'])->name('upload.store');
Route::delete('/delete/{filename}', [FileUploadController::class, 'delete'])->name('upload.delete');

// Ruta de diagnóstico para OCI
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
        'use_path_style' => config('filesystems.disks.oci.use_path_style_endpoint'),
        'ssl_verify' => config('filesystems.disks.oci.http.verify'),
    ];
    
    // 2. Intentar crear un archivo de prueba
    try {
        $testContent = 'Test file created at ' . now();
        Storage::disk('oci')->put('test.txt', $testContent);
        $results['write_test'] = 'SUCCESS ✓ - Archivo de prueba creado';
    } catch (\Exception $e) {
        $results['write_test'] = 'ERROR ✗: ' . $e->getMessage();
    }
    
    // 3. Intentar leer el archivo
    try {
        if (Storage::disk('oci')->exists('test.txt')) {
            $content = Storage::disk('oci')->get('test.txt');
            $results['read_test'] = 'SUCCESS ✓ - Archivo leído correctamente';
        } else {
            $results['read_test'] = 'ERROR ✗: Archivo no existe';
        }
    } catch (\Exception $e) {
        $results['read_test'] = 'ERROR ✗: ' . $e->getMessage();
    }
    
    // 4. Intentar listar archivos
    try {
        $files = Storage::disk('oci')->files();
        $results['list_test'] = 'SUCCESS ✓ - Listado exitoso (' . count($files) . ' archivos)';
        $results['files'] = $files;
    } catch (\Exception $e) {
        $results['list_test'] = 'ERROR ✗: ' . $e->getMessage();
    }
    
    // 5. Intentar eliminar el archivo de prueba
    try {
        if (Storage::disk('oci')->exists('test.txt')) {
            Storage::disk('oci')->delete('test.txt');
            $results['delete_test'] = 'SUCCESS ✓ - Archivo eliminado';
        }
    } catch (\Exception $e) {
        $results['delete_test'] = 'ERROR ✗: ' . $e->getMessage();
    }
    
    return response()->json($results, 200, [], JSON_PRETTY_PRINT);
});
