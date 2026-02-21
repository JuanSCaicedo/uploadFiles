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
        $files = Storage::disk('public')->files('uploads');
        $fileList = [];
        
        foreach ($files as $file) {
            $fileList[] = [
                'name' => basename($file),
                'size' => Storage::disk('public')->size($file),
                'url' => Storage::url($file),
                'date' => date('Y-m-d H:i:s', Storage::disk('public')->lastModified($file))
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
            'file' => 'required|file|max:10240', // máximo 10MB
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filename = time() . '_' . $file->getClientOriginalName();
            
            // Guardar en storage local
            $path = $file->storeAs('uploads', $filename, 'public');
            
            return redirect()->route('upload.index')
                ->with('success', 'Archivo subido exitosamente: ' . $filename);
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
        
        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
            return redirect()->route('upload.index')
                ->with('success', 'Archivo eliminado exitosamente.');
        }
        
        return redirect()->route('upload.index')
            ->with('error', 'Archivo no encontrado.');
    }
}
