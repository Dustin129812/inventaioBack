<?php

namespace App\Http\Controllers;

use App\Models\Envios;
use App\Models\Ingresos;
use App\Models\Inventario;
use App\Models\Movimientos;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Models\Productos;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\DB;

class ExcelController extends Controller
{
    //
    public function importFile(Request $request)
    {
        set_time_limit(600);

        if (!$request->hasFile('import_file')) {
            return response()->json(['error' => 'Archivo no enviado'], 400);
        }

        $file = $request->file('import_file');
        $fileName = time() . '_' . $file->getClientOriginalName();
        $filePath = $file->storeAs('temp-excels', $fileName);
        $fullPath = storage_path('app/' . $filePath);

        try {
            $file = $request->file('import_file');
            $uploadPath = storage_path('app/public/excel/');
            $fileName = $file->getClientOriginalName();
            $file->move($uploadPath, $fileName); //envia el excel
            $filePath = $uploadPath . $fileName; //optiene la direccion
            $reader = IOFactory::createReaderForFile($filePath);
            $reader->setReadDataOnly(true); //lee el excel
            $spreadsheet = $reader->load($filePath);
            $sheet = $spreadsheet->getSheetByName('STOCK JNR SALIDA');
            if (!$sheet) {
                throw new \Exception("No se encontró la hoja 'STOCK JNR SALIDA'");
            }

            $highestRow = $sheet->getHighestRow();
            $user = $request->user();
            $bodega = $user->bodega;

            DB::transaction(function () use ($sheet, $highestRow, $user, $bodega) {
                $ingreso = Ingresos::create([
                    'fecha_ingreso' => now(),
                    'user_id' => $user->id,
                    'bodega_id' => $bodega->id
                ]);

                for ($row = 6; $row <= $highestRow; $row++) {
                    $codigo = $sheet->getCell('C' . $row)->getValue();

                    //Validar si la fila está vacía
                    if (empty($codigo)) continue;

                    $nombre = $sheet->getCell('B' . $row)->getValue();
                    $item = $sheet->getCell('A' . $row)->getValue();
                    $cantidad = (int) $sheet->getCell('D' . $row)->getValue();

                    $producto = Productos::updateOrCreate(
                        ['codigo' => $codigo],
                        [
                            'nombre' => $nombre,
                            'item' => $item
                        ]
                    );

                    $inventario = Inventario::firstOrCreate(
                        [
                            'producto_id' => $producto->id,
                            'bodega_id' => $bodega->id
                        ],
                        ['stock' => 0]
                    );
                    $inventario->increment('stock', $cantidad);

                    $ingreso->productos()->attach($producto->id, ['cantidad' => $cantidad]);

                    Movimientos::create([
                        'producto_id' => $producto->id,
                        'bodega_id' => $bodega->id,
                        'user_id' => $user->id,
                        'tipo' => 'importacion',
                        'cantidad' => $cantidad
                    ]);
                }
            });

            if (file_exists($fullPath)) {
                unlink($fullPath);
            }
            return response()->json(['message' => 'Importación exitosa'], 200);
        } catch (\Exception $e) {
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }

            return response()->json(['error' => 'Error en línea: ' . $e->getLine() . ' - ' . $e->getMessage()], 500);
        }
    }

    public function exportExcel(Request $request)
    {
        $tipo = $request->query('tipo', 'productos');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = [];
        $query = null;

        switch ($tipo) {

            case 'productos':

                $headers = ['item', 'Producto', 'Código', 'Cantidad'];

                $query = app(ProductoController::class)
                    ->queryProductos($request);

                break;

            case 'ingresos':

                $headers = ['ID', 'Producto', 'Cantidad', 'Fecha'];

                $query = Ingresos::with('productos');

                break;

            case 'envios':

                $headers = ['ID', 'Producto', 'Cantidad', 'Destino', 'Fecha'];

                $query = Envios::with('productos');

                break;
        }
        // Encabezados
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '1', $header);
            $col++;
        }
        $lastColumn = $sheet->getHighestColumn();
        $lastColumn = $sheet->getHighestColumn();

        $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 12
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '002B5B'] // azul
            ]
        ]);
        //auto ajustar columnas
        foreach (range('A', $sheet->getHighestColumn()) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        // Filtro por fechas
        if ($request->filled('inicio') && $request->filled('fin') && $query) {
            $query->whereBetween('created_at', [$request->inicio, $request->fin]);
        }

        $datos = $query ? $query->get() : collect();

        $row = 2;

        foreach ($datos as $item) {

            if ($tipo === 'productos') {

                $sheet->fromArray([
                    $item->item,
                    $item->nombre,
                    $item->codigo,
                    $item->stock
                ], null, "A{$row}");

                $row++;
            }

            if ($tipo === 'ingresos') {

                foreach ($item->productos as $producto) {

                    $sheet->fromArray([
                        $item->id,
                        $producto->nombre,
                        $producto->pivot->cantidad,
                        $item->fecha_ingreso
                    ], null, "A{$row}");

                    $row++;
                }
            }

            if ($tipo === 'envios') {

                foreach ($item->productos as $producto) {

                    $sheet->fromArray([
                        $item->id,
                        $producto->nombre,
                        $producto->pivot->cantidad,
                        $item->direccion,
                        $item->fecha_envio
                    ], null, "A{$row}");

                    $row++;
                }
            }
        }
        //bordes para la tabla
        $sheet->getStyle("A1:{$sheet->getHighestColumn()}{$row}")
            ->getBorders()
            ->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        //filtros del excel
        $sheet->setAutoFilter("A1:{$sheet->getHighestColumn()}1");
        //congelar encabezado
        $sheet->freezePane('A2');
        //alternar color entre filas
        for ($i = 2; $i <= $row; $i++) {

            if ($i % 2 == 0) {

                $sheet->getStyle("A{$i}:{$sheet->getHighestColumn()}{$i}")
                    ->applyFromArray([
                        'fill' => [
                            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'F5F5F5']
                        ]
                    ]);
            }
        }
        $fileName = "reporte_{$tipo}.xlsx";

        $writer = new Xlsx($spreadsheet);

        return new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        }, 200, [
            "Content-Type" => "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
            "Content-Disposition" => "attachment; filename=\"{$fileName}\"",
            "Cache-Control" => "max-age=0",
        ]);
    }
}
