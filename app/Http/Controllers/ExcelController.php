<?php

namespace App\Http\Controllers;

use App\Models\Envios;
use App\Models\Ingresos;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Models\Productos;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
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

public function exportExcel(Request $request)
{
    $tipo = $request->query('tipo', 'productos');

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // Encabezados
    if ($tipo === 'productos') {
        $sheet->setCellValue('A1', 'item');
        $sheet->setCellValue('B1', 'Producto');
        $sheet->setCellValue('C1', 'Código');
        $sheet->setCellValue('D1', 'Cantidad');
        $query = Productos::query();
    } elseif ($tipo === 'ingresos') {
        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Producto');
        $sheet->setCellValue('C1', 'Cantidad');
        $sheet->setCellValue('D1', 'Fecha');
        $query = Ingresos::query();
    } elseif ($tipo === 'envios') {
        $sheet->setCellValue('A1', 'ID');
        $sheet->setCellValue('B1', 'Producto');
        $sheet->setCellValue('C1', 'Cantidad');
        $sheet->setCellValue('D1', 'Destino');
        $sheet->setCellValue('E1', 'Fecha');
        $query = Envios::query();
    }

    if ($request->filled('inicio') && $request->filled('fin') && isset($query)) {
        $query->whereBetween('created_at', [$request->inicio, $request->fin]);
    }

    $datos = isset($query) ? $query->get() : collect();

    // Llenar datos
    $row = 2;
    foreach ($datos as $item) {
        if ($tipo === 'productos') {
            $sheet->setCellValue("A{$row}", $item->item);
            $sheet->setCellValue("B{$row}", $item->nombre);
            $sheet->setCellValue("C{$row}", $item->codigo);
            $sheet->setCellValue("D{$row}", $item->cantidad);
        } elseif ($tipo === 'ingresos') {
            foreach ($item->productos as $producto) {
                $sheet->setCellValue("A{$row}", $item->id);
                $sheet->setCellValue("B{$row}", $producto->nombre);
                $sheet->setCellValue("C{$row}", $producto->pivot->cantidad);
                $sheet->setCellValue("D{$row}", $item->fecha_ingreso);
                $row++;
            }
        } elseif ($tipo === 'envios') {
            foreach ($item->productos as $producto) {
                $sheet->setCellValue("A{$row}", $item->id);
                $sheet->setCellValue("B{$row}", $producto->nombre);
                $sheet->setCellValue("C{$row}", $producto->pivot->cantidad);
                $sheet->setCellValue("D{$row}", $item->direccion);
                $sheet->setCellValue("E{$row}", $item->fecha_envio);
                $row++;
            }
        }
        $row++;
    }

    $fileName = "reporte_{$tipo}.xlsx";
    $writer = new Xlsx($spreadsheet);

    // ✅ Devolver con StreamedResponse (Laravel-friendly)
    return new StreamedResponse(function () use ($writer) {
        $writer->save('php://output');
    }, 200, [
        "Content-Type" => "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
        "Content-Disposition" => "attachment; filename=\"{$fileName}\"",
        "Cache-Control" => "max-age=0",
    ]);
}
}
