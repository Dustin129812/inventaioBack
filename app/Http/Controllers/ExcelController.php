<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Models\Productos;

class ExcelController extends Controller
{
    //
    public function importFile(Request $request)
{
    set_time_limit(600);

    try {
        if (!$request->hasFile('import_file')) {
            return response()->json(['error' => 'Archivo no enviado'], 400);
        }

        $file = $request->file('import_file');
        $uploadPath = storage_path('app/public/excel/');//donde se va a guardar el excel
        $fileName = $file->getClientOriginalName();
        $file->move($uploadPath, $fileName);//envia el excel

        $filePath = $uploadPath . $fileName; //optiene la direccion

        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);//lee el excel
        $spreadsheet = $reader->load($filePath);

        $sheet = $spreadsheet->getSheetByName('STOCK JNR SALIDA');

        $highestRow = $sheet->getHighestRow();

        for ($row = 6; $row <= $highestRow; $row++) {
            // Leer datos de cada fila
            $codigo = $sheet->getCell('C' . $row)->getValue();
            $nombre = $sheet->getCell('B' . $row)->getValue();
            $item = $sheet->getCell('A' . $row)->getValue();
            $cantidad = $sheet->getCell('D' . $row)->getValue();

            // ... otros campos...

            Productos::updateOrCreate(
                ['codigo' => $codigo],
                [
                    'nombre' => $nombre,
                    'item'=> $item,
                    'cantidad'=> $cantidad,

                ]
            );
        }

        return response()->json(['message' => 'Importación exitosa'], 200);

    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
}
}
