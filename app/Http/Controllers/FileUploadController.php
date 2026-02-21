<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FileUploadController extends Controller
{
    /**
     * Muestra el formulario de subida de archivos
     */
    public function index()
    {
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
     * Maneja la subida del archivo
     */
    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:10240', // 10 MB
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');

            // Nombre del archivo
            $filename = time() . '_' . $file->getClientOriginalName();

            // Guardar en OCI Object Storage
            $path = $file->storeAs('uploads', $filename, 'oci');

            return redirect()->route('upload.index')
                ->with('success', 'Archivo subido exitosamente a OCI: ' . $filename);
        }

        return redirect()->route('upload.index')
            ->with('error', 'No se pudo subir el archivo.');
    }

    /**
     * Elimina un archivo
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
